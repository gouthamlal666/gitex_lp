/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./resources/views/**/*.blade.php', './public/assets/js/**/*.js', './app/Livewire/**/*.php'],
  theme: {
    extend: {
      colors: {
        gold: { DEFAULT: '#DAAD55', 50: '#FBF4E3', 100: '#F8E7B5', 200: '#F3DA95', 300: '#E9C574', 400: '#E5BF66', 500: '#DAAD55', 600: '#B8862F', 700: '#8F6823' },
        navy: { DEFAULT: '#001024', 950: '#000C1C', 900: '#001024', 850: '#041733', 800: '#071A33', 700: '#0C2443', 600: '#16304F' },
        slate: { DEFAULT: '#334155' },
        mist: '#F0F5FA',
      },
      fontFamily: {
        sans: ['Montserrat', 'Montserrat Fallback', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
      },
      letterSpacing: { tightest: '-0.045em', eyebrow: '0.22em' },
      maxWidth: { site: '1240px' },
      borderRadius: { xl2: '14px', '4xl': '28px' },
      boxShadow: {
        gold: '0 10px 30px -10px rgba(218,173,85,.6), inset 0 1px 0 rgba(255,255,255,.4)',
        navy: '0 12px 30px -12px rgba(0,16,36,.7)',
        lift: '0 30px 60px -30px rgba(0,16,36,.45)',
        card: '0 1px 0 rgba(255,255,255,.06) inset, 0 30px 60px -30px rgba(0,0,0,.6)',
      },
      backgroundImage: {
        'gold-btn': 'linear-gradient(110deg,#F3DA95 0%,#DAAD55 45%,#B8862F 75%,#E9C574 100%)',
        'gold-text': 'linear-gradient(100deg,#F8E7B5 0%,#E5BF66 35%,#DAAD55 60%,#B8862F 100%)',
        'gold-line': 'linear-gradient(90deg,transparent,#DAAD55,transparent)',
      },
      keyframes: {
        marquee: { from: { transform: 'translateX(0)' }, to: { transform: 'translateX(-50%)' } },
        kenburns: { from: { transform: 'scale(1.12)' }, to: { transform: 'scale(1.02)' } },
        floaty: { '0%,100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-10px)' } },
        pulsering: { '0%': { boxShadow: '0 0 0 0 rgba(218,173,85,.55)' }, '100%': { boxShadow: '0 0 0 14px rgba(218,173,85,0)' } },
      },
      animation: {
        marquee: 'marquee 38s linear infinite',
        'marquee-slow': 'marquee 70s linear infinite',
        kenburns: 'kenburns 14s ease-out both',
        floaty: 'floaty 6s ease-in-out infinite',
        pulsering: 'pulsering 1.8s ease-out infinite',
      },
    },
  },
  plugins: [],
};
