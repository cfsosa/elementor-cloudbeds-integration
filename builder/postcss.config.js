const purgecss = require('@fullhuman/postcss-purgecss');
const autoPrefixer = require('autoprefixer');

module.exports = {
    plugins: [
        // purgecss({
        //     content: ['../**/*.php','../**/*.js','../**/*.html'],
        //     safelist: [ 'container']
        // }),
        autoPrefixer,
        ],
};



