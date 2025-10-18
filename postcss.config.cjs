module.exports = {
  plugins: {
    'postcss-import': {
      filter: (filename) => {
        // Don't try to import node_modules or JS files
        return !filename.includes('node_modules/tailwindcss') && !filename.endsWith('.js');
      },
    },
    'tailwindcss/nesting': {},
    tailwindcss: {},
    autoprefixer: {},
  },
}
