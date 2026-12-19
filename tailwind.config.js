/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
            },
            colors: {
                dsp: {
                    bg: '#F8FAFC',       // Latar belakang utama abu-abu sangat muda
                    surface: '#FFFFFF',  // Kartu putih bersih
                    card: '#F1F5F9',     // Latar kotak sekunder / badge lembut
                    border: '#E2E8F0',   // Garis tepi kartu & input tipis
                    primary: '#1E293B',  // Warna tombol utama & aksen aktif (Dark Slate)
                    primaryHover: '#0F172A',
                    muted: '#64748B',    // Teks label & subjudul
                    ink: '#18202C',      // Teks judul utama
                },
            },
        },
    },
    plugins: [],
};