# SILMA TTS runner for generate.cjs (local, CPU, no network). Licence: Apache-2.0 (silma-ai/silma-tts); vocoder
# charactr/vocos-mel-24khz is MIT. Usage: python -X utf8 silma_gen.py jobs.json
# jobs.json: [{"text": "...", "out": "C:/.../x.wav", "seed": 1234, "gen": 1.6, "cut": false}, ...]  -> one wav per job.
# "cut": true keeps only the first syllable: the text is a short word whose 2nd consonant is a stop (بَتَبَ), and the
# audio is cut at that stop's silent closure. SILMA says a lone syllable badly ("aah"), but says it well inside a word.
# The model loads once for the whole list. The same text and seed always give the same audio.
import sys, types, os, glob, json
# Optional packages SILMA imports but we do not need (our text is fully vowelled; the reference transcript is given).
# pynini (needed by nemo) does not build on Windows.
for name, attrs in {
    'nemo_text_processing': {}, 'nemo_text_processing.text_normalization': {},
    'nemo_text_processing.text_normalization.normalize': {'Normalizer': object},
    'catt_tashkeel': {'CATTEncoderOnly': object}, 'transformers': {'pipeline': None},
}.items():
    m = types.ModuleType(name); m.__dict__.update(attrs); sys.modules[name] = m
import numpy as np
import torch, torchaudio, soundfile as sf
def _load(path, *a, **k):  # torchaudio's own loader needs torchcodec, which is not installed
    d, sr = sf.read(path, dtype="float32", always_2d=True)
    return torch.from_numpy(d.T.copy()), sr
torchaudio.load = _load
from importlib.resources import files
from omegaconf import OmegaConf
from hydra.utils import get_class
from silma_tts.infer import utils_infer as U
from silma_tts.model.utils import seed_everything

hub = os.environ.get('HF_HUB_CACHE') or os.path.expanduser('~/.cache/huggingface/hub')
def snap(repo):
    found = glob.glob(f'{hub}/models--{repo.replace("/", "--")}/snapshots/*')
    if not found: sys.exit(f'{repo} is not downloaded. See "Offline clip generator" in shared/qaida/README.md.')
    return found[0]
silma, vocos = snap('silma-ai/silma-tts'), snap('charactr/vocos-mel-24khz')
cfg = OmegaConf.load(str(files('silma_tts').joinpath('config.yaml')))
model = U.load_model(get_class(f'silma_tts.model.{cfg.model.backbone}'), cfg.model.arch, f'{silma}/model.pt',
                     cfg.model.mel_spec.mel_spec_type, f'{silma}/vocab.txt', 'euler', False, 'cpu')
voc = U.load_vocoder(cfg.model.mel_spec.mel_spec_type, True, vocos, 'cpu')
ref = str(files('silma_tts').joinpath('infer/ref_audio_samples/ar.ref.24k.wav'))
ref_text = 'ويدقق النظر في القرآن الكريم وسائر الكتب السماوية ويتبع مسالك الرسل العظام عليهم الصلاة والسلام.'
ref_audio, ref_text = U.preprocess_ref_audio_text(ref, ref_text, show_info=lambda *a: None)
ref_dur = sf.info(ref_audio).duration
quiet = lambda *a: None

def first_syllable(x, sr):
    """The first consonant and vowel of a word, cut at the silent closure of the stop that follows."""
    hop = int(sr * 0.005)
    fr = np.array([np.sqrt(np.mean(x[i:i + hop] ** 2)) for i in range(0, len(x) - hop, hop)])
    pk = fr.max()
    on = int(np.argmax(fr > pk * 0.03))                         # low threshold keeps a quiet ص/س/ث hiss
    end = len(fr) - int(np.argmax(fr[::-1] > pk * 0.08))
    vowel = on + int(np.argmax(fr[on:on + max(2, int((end - on) * 0.45))]))   # loudest point of the first vowel
    cut = vowel + 4 + int(np.argmin(fr[vowel + 4:on + max(vowel - on + 6, int((end - on) * 0.7))]))  # closure after it
    seg = x[on * hop:cut * hop].copy()
    f = min(len(seg) // 4, int(sr * 0.02))
    if f: seg[-f:] *= np.linspace(1, 0, f)
    return seg

for job in json.load(open(sys.argv[1], encoding='utf8')):
    seed_everything(int(job.get('seed', 1234)))
    wav, sr, _ = U.infer_process(ref_audio, ref_text, job['text'], model, voc, nfe_step=32, cfg_strength=2.0,
                                 fix_duration=ref_dur + float(job.get('gen', 1.6)), device='cpu',
                                 show_info=quiet, force_tashkeel=False)
    if job.get('cut'):
        wav = first_syllable(np.asarray(wav, dtype='float32'), sr)
    sf.write(job['out'], wav, sr)
    print('done', job['out'], flush=True)
