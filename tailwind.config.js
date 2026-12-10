/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./admin/**/*.php",
    "./cashier/**/*.php",
    "./auth/**/*.php",
    "./index.php",
    "./api/**/*.php"
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          50: '#f0f9ff',
          500: '#0ea5e9',
          600: '#0284c7',
          700: '#0369a1'
        }
      }
    }
  },
  plugins: []
}
