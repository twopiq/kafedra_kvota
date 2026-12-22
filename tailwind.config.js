/** @type {import('tailwindcss').Config} */
module.exports = {
    darkMode: 'class',
    content: ['./resources/views/**/*.blade.php'],
    theme: {
        extend: {
            fontFamily: { sans: ['Manrope', 'system-ui', 'sans-serif'] },
        },
    },
    plugins: [],
};
