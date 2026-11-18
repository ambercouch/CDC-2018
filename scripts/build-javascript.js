/* Shared by npm and Gulp. Keep the input order stable: vendors before theme code. */
const fs = require('fs');
const path = require('path');
const terser = require('terser');
const root = path.resolve(__dirname, '..');
const sources = [
    'node_modules/fitvids/dist/fitvids.js',
    'node_modules/remodal/dist/remodal.js',
    'node_modules/flickity/dist/flickity.pkgd.js',
    'assets/js/ac-inuk.js',
    'assets/js/customizer.js',
    'assets/js/html5.js',
    'assets/js/keyboard-image-navigation.js',
    'assets/js/navigation.js',
    'assets/js/plugins.js',
    'assets/js/skip-link-focus-fix.js'
];

async function build() {
    const source = sources.map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');
    const result = await terser.minify(source);
    const destination = process.env.CDC_JS_OUTPUT || path.join(root, 'dist/js/main.js');
    fs.mkdirSync(path.dirname(destination), { recursive: true });
    fs.writeFileSync(destination, result.code);
    const context = await terser.minify(fs.readFileSync(path.join(root, 'assets/js/service-context.js'), 'utf8'));
    fs.writeFileSync(path.join(path.dirname(destination), 'service-context.js'), context.code);
}

module.exports = build;
if (require.main === module) {
    build().catch(error => { console.error(error); process.exitCode = 1; });
}
