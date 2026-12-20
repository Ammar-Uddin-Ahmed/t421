// Expo's default Metro config, plus the shared Qaida folder (../shared: lessons, engine, audio) that the website uses too.
const path = require('path');
const { getDefaultConfig } = require('expo/metro-config');
const { generate } = require('./scripts/qaida-audio.cjs');

// Regenerates src/qaida/audioMap.ts; stops a release build whose Qaida audio fails validate:release.
generate();

const config = getDefaultConfig(__dirname);
config.watchFolders = [...(config.watchFolders ?? []), path.resolve(__dirname, '../shared')];
// Files in ../shared (the audio assets) resolve packages such as react-native from this app's node_modules.
config.resolver.nodeModulesPaths = [...(config.resolver.nodeModulesPaths ?? []), path.resolve(__dirname, 'node_modules')];

module.exports = config;
