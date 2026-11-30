import js from '@eslint/js';
import globals from 'globals';

export default [
    {
        files: ['public/js/**/*.js'],
        languageOptions: {
            globals: globals.browser,
        },
        rules: js.configs.recommended.rules,
    },
];