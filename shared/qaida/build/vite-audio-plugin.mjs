// Vite plugin: `import audio from 'virtual:qaida-audio'` gives { "ba.mp3": "<served url>", ... }.
//
// Real recordings come from shared/qaida/audio/. Placeholders from audio-placeholders/ are added only on the dev server,
// or when QAIDA_PLACEHOLDERS=1 is set for a local build, so a normal production build can never ship one.
// A file with neither is simply absent: the player then stays silent for it.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const ID = 'virtual:qaida-audio';

export default function qaidaAudio() {
  let withPlaceholders = false;
  return {
    name: 'lisan-qaida-audio',
    configResolved(config) {
      withPlaceholders = config.command === 'serve' || process.env.QAIDA_PLACEHOLDERS === '1';
    },
    resolveId(id) {
      return id === ID ? '\0' + ID : null;
    },
    load(id) {
      if (id !== '\0' + ID) return null;
      const list = (dir) => (fs.existsSync(dir) ? fs.readdirSync(dir).filter((f) => f.endsWith('.mp3')) : []);
      const files = new Map();
      if (withPlaceholders) for (const f of list(path.join(ROOT, 'audio-placeholders'))) files.set(f, path.join(ROOT, 'audio-placeholders', f));
      for (const f of list(path.join(ROOT, 'audio'))) files.set(f, path.join(ROOT, 'audio', f));
      const entries = [...files.entries()];
      const imports = entries.map(([, p], i) => `import a${i} from ${JSON.stringify(p.replace(/\\/g, '/') + '?url')};`).join('\n');
      const map = entries.map(([f], i) => `${JSON.stringify(f)}: a${i}`).join(',\n');
      return `${imports}\nexport default {\n${map}\n};\n`;
    },
  };
}
