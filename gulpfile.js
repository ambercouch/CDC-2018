var siteLocalUrl = 'cathedraldentalclinic.local';
var defaultBrowser = ['C:\\Program Files \\Firefox Developer Edition\\firefox.exe', 'Chrome'];

const gulp = require('gulp');
const sass = require('gulp-sass');
const concat = require('gulp-concat');
const sourcemaps = require('gulp-sourcemaps');
const postcss = require('gulp-postcss');
const autoprefixer = require('autoprefixer');
const cssnano = require('cssnano');
const browserSync = require('browser-sync').create();
const svgstore = require('gulp-svgstore');
const svgmin = require('gulp-svgmin');
const rename = require('gulp-rename');

/*
 SOURCE FILES
 */
// JavaScript inputs and minification live in scripts/build-javascript.js.
var jsNpmPath = 'node_modules/';
var cssNpmScripts = [
    //Add any vendor css scripts here that you want to include
    //'flickity/dist/flickity.css'
    'remodal/dist/remodal.css',
    'remodal/dist/remodal-default-theme.css',
];

for (var i = 0; i < cssNpmScripts.length; i++) {
    //Add the default path
    cssNpmScripts[i] = jsNpmPath + cssNpmScripts[i];
}




/*
 GULP TASKS
 */

//TASK: scripts - Build ordered vendor/theme inputs with pinned Terser
function scripts() {
    return require('./scripts/build-javascript')();
}


//compile scss into css
function styles() {
    return gulp.src('assets/scss/style.scss')
        .pipe(sourcemaps.init())
        .pipe(sass().on('error',sass.logError))
        .pipe(postcss([ autoprefixer(), cssnano() ]))
        .pipe(concat('style.css'))
        .pipe(sourcemaps.write('.'))
        .pipe(gulp.dest('.'))
        .pipe(browserSync.stream());
}

function svgdefs() {
    return gulp
        .src('assets/images/svg/*.svg')
        .pipe(svgmin())
        .pipe(rename({prefix: 'icon-'}))
        .pipe(svgstore())
        .pipe(rename("defs.svg"))
        .pipe(gulp.dest('assets/images/'));
}

function serve() {
    browserSync.init({
        proxy: siteLocalUrl,
        browser: defaultBrowser
    });

    gulp.watch("assets/scss/**/*.scss",  styles);
    gulp.watch("assets/images/svg/**/*.svg", svgdefs).on('change', browserSync.reload);
    gulp.watch("assets/js/**/*.js", scripts ).on('change', browserSync.reload);

}

exports.serve = serve;
exports.styles = styles;
exports.style = styles;
exports.scripts = scripts;
exports.svgdefs = svgdefs;
