import React, { useState, useRef } from 'react';
import { 
  ArrowRight, 
  Gift, 
  Eye, 
  EyeOff, 
  CheckCircle2, 
  AlertCircle,
  Loader2 
} from 'lucide-react';
import { authService } from '../services/authService';
import TurnstileWidget from './molecules/TurnstileWidget';
import TextInput from './molecules/TextInput';
import Checkbox from './molecules/Checkbox';
import GoogleAuthButton from './molecules/GoogleAuthButton';

export default function RegisterPage({
  onRegisterSuccess = () => {},
  onNavigateLogin = () => {},
  onNavigateLegal = () => {},
  onBackToHome = () => {}
}) {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [preference, setPreference] = useState('Pria');
  const [agreeAge, setAgreeAge] = useState(true);
  const [agreePromo, setAgreePromo] = useState(true);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');
  const [turnstileToken, setTurnstileToken] = useState(null);
  const turnstileRef = useRef(null);

  // Password strength calculation
  const getPasswordStrength = () => {
    if (!password) return { text: '-', color: 'text-neutral-400', level: 0 };
    if (password.length < 6) {
      return { text: 'Lemah', color: 'text-red-600', level: 1 };
    } else if (password.length < 10) {
      return { text: 'Sedang', color: 'text-amber-600', level: 2 };
    } else {
      return { text: 'Sangat Kuat', color: 'text-emerald-600', level: 3 };
    }
  };

  const strength = getPasswordStrength();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setErrorMessage('');
    setSuccessMessage('');

    if (!name.trim()) {
      setErrorMessage('Nama lengkap wajib diisi.');
      return;
    }

    if (!email.trim() || !email.includes('@')) {
      setErrorMessage('Format alamat email resmi tidak valid.');
      return;
    }

    if (!phone.trim()) {
      setErrorMessage('Nomor handphone / WhatsApp wajib diisi.');
      return;
    }

    if (password.length < 6) {
      setErrorMessage('Kata sandi minimal 6 karakter.');
      return;
    }

    if (!agreeAge) {
      setErrorMessage('Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Privasi Tusko.');
      return;
    }

    setIsLoading(true);

    try {
      const formattedPhone = phone.startsWith('+62') ? phone : `+62${phone.replace(/^0/, '')}`;
      const result = await authService.register({
        name: name.trim(),
        email: email.trim().toLowerCase(),
        password: password,
        phone: formattedPhone,
        role: 'customer',
      }, turnstileToken);

      setSuccessMessage(`🎉 ${result.message || 'Akun Berhasil Dibuat!'} Voucher Diskon 15% telah ditambahkan.`);
      setTimeout(() => {
        onRegisterSuccess(result.user);
      }, 500);
    } catch (err) {
      if (err.errors) {
        const firstErr = Object.values(err.errors)[0];
        setErrorMessage(Array.isArray(firstErr) ? firstErr[0] : firstErr);
      } else {
        setErrorMessage(err.message || 'Gagal mendaftarkan akun. Silakan coba beberapa saat lagi.');
      }
      setTurnstileToken(null);
      turnstileRef.current?.reset();
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="bg-neutral-50 text-black antialiased selection:bg-black selection:text-white min-h-screen flex flex-col justify-between">
      {/* 1. Top Announcement Bar */}
      <div className="bg-black text-white text-[11px] font-bold py-2 px-4 text-center tracking-wider uppercase">
        <div className="max-w-7xl mx-auto flex items-center justify-center gap-2">
          <Gift className="text-amber-400 shrink-0" size={15} />
          <span>DAPATKAN VOUCHER DISKON 15% DENGAN MENDAFTAR MEMBER TUSKO CLUB HARI INI</span>
        </div>
      </div>

      {/* 2. Header Navigation */}
      <header className="bg-white border-b border-neutral-200 sticky top-0 z-50">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
          {/* Brand Logo */}
          <button 
            type="button" 
            onClick={onBackToHome}
            className="flex items-center gap-2 group shrink-0 cursor-pointer text-left"
          >
            <div className="w-9 sm:w-11 h-9 sm:h-10 bg-black text-white flex items-center justify-center font-sport font-black text-xl sm:text-2xl tracking-tighter -skew-x-6 group-hover:bg-neutral-800 transition-colors">
              T
            </div>
            <div className="leading-none">
              <span className="font-sport font-black text-xl sm:text-2xl tracking-tight uppercase text-black">
                TUSKO<span className="text-amber-500">.</span>
              </span>
              <span className="block text-[8px] sm:text-[9px] font-bold tracking-widest text-neutral-400 uppercase">
                Performance
              </span>
            </div>
          </button>

          {/* Link to Login */}
          <button 
            type="button"
            onClick={onNavigateLogin}
            className="flex items-center gap-1.5 text-xs font-bold text-neutral-600 hover:text-black uppercase tracking-wider transition-colors cursor-pointer"
          >
            <span>Sudah Member? Masuk</span>
            <ArrowRight size={15} />
          </button>
        </div>
      </header>

      {/* 3. Main Registration Container */}
      <main className="max-w-lg w-full mx-auto px-4 py-8 sm:py-12 flex-1">
        {/* Member Benefit Highlight Card */}
        <div className="bg-black text-white p-5 sm:p-6 mb-6 border border-neutral-800 relative overflow-hidden">
          <div className="flex items-center gap-3 mb-3">
            <div className="w-9 h-9 bg-amber-500 text-black flex items-center justify-center font-sport font-black text-lg shrink-0 -skew-x-6">
              ★
            </div>
            <div>
              <span className="text-[9px] font-bold text-amber-400 uppercase tracking-widest block">
                PROGRAM KEANGGOTAAN RESMI
              </span>
              <h2 className="font-sport font-black text-base sm:text-lg uppercase tracking-tight text-white leading-tight">
                KEUNTUNGAN MEMBER TUSKO CLUB
              </h2>
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2.5 text-[11px] text-neutral-300 pt-2 border-t border-neutral-800">
            <div className="flex items-center gap-1.5">
              <CheckCircle2 size={14} className="text-amber-400 shrink-0" />
              <span>Diskon 15% Pesanan 1</span>
            </div>
            <div className="flex items-center gap-1.5">
              <CheckCircle2 size={14} className="text-amber-400 shrink-0" />
              <span>Poin Belanja Seumur Hidup</span>
            </div>
            <div className="flex items-center gap-1.5">
              <CheckCircle2 size={14} className="text-amber-400 shrink-0" />
              <span>Akses Awal Rilis Sepatu</span>
            </div>
            <div className="flex items-center gap-1.5">
              <CheckCircle2 size={14} className="text-amber-400 shrink-0" />
              <span>Gratis Ongkir &amp; Retur 14 Hari</span>
            </div>
          </div>
        </div>

        {/* Registration Form Box */}
        <div className="bg-white border border-neutral-300 p-6 sm:p-8 shadow-sm">
          <div className="mb-6">
            <h1 className="font-sport font-black text-2xl sm:text-3xl uppercase italic tracking-tight text-black">
              BUAT AKUN BARU
            </h1>
            <p className="text-xs text-neutral-500 mt-1">
              Lengkapi data diri Anda dalam waktu kurang dari 1 menit.
            </p>
          </div>

          {/* T41: Daftar via Google (hanya bila diaktifkan admin) */}
          <GoogleAuthButton
            label="Daftar Cepat dengan Google"
            onStart={() => { setErrorMessage(''); setSuccessMessage(''); }}
          >
            {/* Divider */}
            <div className="relative flex items-center justify-center my-6">
              <div className="border-t border-neutral-200 w-full" />
              <span className="bg-white px-3 text-[10px] font-bold text-neutral-400 uppercase tracking-widest absolute">
                ATAU DAFTAR DENGAN EMAIL
              </span>
            </div>
          </GoogleAuthButton>

          {/* Feedback Banners */}
          {errorMessage && (
            <div className="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
              <AlertCircle size={15} className="shrink-0 text-red-500" />
              <span>{errorMessage}</span>
            </div>
          )}

          {successMessage && (
            <div className="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
              <CheckCircle2 size={15} className="shrink-0 text-emerald-600" />
              <span>{successMessage}</span>
            </div>
          )}

          {/* Form Inputs */}
          <form onSubmit={handleSubmit} className="space-y-4">
            {/* Full Name */}
            <div>
              <label 
                htmlFor="reg-name" 
                className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700 mb-1"
              >
                NAMA LENGKAP *
              </label>
              <TextInput
                type="text"
                name="reg-name"
                required
                placeholder="Contoh: Budi Pratama"
                value={name}
                onChange={setName}
              />
            </div>

            {/* Email */}
            <div>
              <label 
                htmlFor="reg-email" 
                className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700 mb-1"
              >
                ALAMAT EMAIL RESMI *
              </label>
              <TextInput
                type="email"
                name="reg-email"
                required
                placeholder="nama@email.com"
                value={email}
                onChange={setEmail}
              />
            </div>

            {/* WhatsApp Phone Number */}
            <div>
              <label 
                htmlFor="reg-phone" 
                className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700 mb-1"
              >
                NOMOR HANDPHONE / WHATSAPP *
              </label>
              <TextInput
                type="tel"
                name="reg-phone"
                required
                prefix="+62"
                placeholder="812-3456-7890"
                value={phone}
                onChange={setPhone}
              />
              <p className="text-[10px] text-neutral-400 mt-1">
                Digunakan untuk pengiriman notifikasi resi dan kode voucher.
              </p>
            </div>

            {/* Password */}
            <div>
              <label 
                htmlFor="reg-password" 
                className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700 mb-1"
              >
                KATA SANDI *
              </label>
              <div className="relative">
                <TextInput
                  type={showPassword ? 'text' : 'password'}
                  name="reg-password"
                  required
                  placeholder="Minimal 8 karakter kombinasi huruf & angka"
                  value={password}
                  onChange={setPassword}
                />
                <button 
                  type="button" 
                  onClick={() => setShowPassword(!showPassword)} 
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-black text-base p-1 cursor-pointer"
                  title={showPassword ? 'Sembunyikan Sandi' : 'Tampilkan Sandi'}
                >
                  {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>

              {/* Password Strength Indicator */}
              <div className="mt-2 flex items-center gap-1.5">
                <div 
                  className={`h-1 flex-1 transition-colors ${
                    strength.level >= 1 
                      ? strength.level === 1 
                        ? 'bg-red-500' 
                        : strength.level === 2 
                          ? 'bg-amber-500' 
                          : 'bg-emerald-500'
                      : 'bg-neutral-200'
                  }`}
                />
                <div 
                  className={`h-1 flex-1 transition-colors ${
                    strength.level >= 2 
                      ? strength.level === 2 
                        ? 'bg-amber-500' 
                        : 'bg-emerald-500'
                      : 'bg-neutral-200'
                  }`}
                />
                <div 
                  className={`h-1 flex-1 transition-colors ${
                    strength.level >= 3 ? 'bg-emerald-500' : 'bg-neutral-200'
                  }`}
                />
                <span className={`text-[10px] font-bold ml-1 ${strength.color}`}>
                  Kekuatan: {strength.text}
                </span>
              </div>
            </div>

            {/* Shopping Preferences */}
            <div className="pt-1">
              <label className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                PREFERENSI KOLEKSI BELANJA
              </label>
              <div className="grid grid-cols-3 gap-2">
                {['Pria', 'Wanita', 'Semua'].map((pref) => (
                  <button 
                    key={pref}
                    type="button" 
                    onClick={() => setPreference(pref)}
                    className={`font-bold text-xs py-2 px-1 text-center transition-colors cursor-pointer ${
                      preference === pref 
                        ? 'border-2 border-black bg-black text-white' 
                        : 'border border-neutral-300 hover:border-black bg-white text-neutral-800'
                    }`}
                  >
                    {pref.toUpperCase()}
                  </button>
                ))}
              </div>
            </div>

            {/* Checkboxes Agreements */}
            <div className="space-y-2.5 pt-2 text-xs text-neutral-600">
              <label className="flex items-start gap-2.5 cursor-pointer select-none">
                <Checkbox
                  checked={agreeAge}
                  onChange={setAgreeAge}
                  ariaLabel="Setuju syarat dan ketentuan"
                />
                <span className="leading-relaxed text-[11px]">
                  Saya berusia di atas 17 tahun dan setuju dengan{' '}
                  <button 
                    type="button" 
                    onClick={() => onNavigateLegal('terms')}
                    className="underline text-black font-bold cursor-pointer"
                  >
                    Syarat &amp; Ketentuan
                  </button>{' '}
                  serta{' '}
                  <button 
                    type="button" 
                    onClick={() => onNavigateLegal('privacy')}
                    className="underline text-black font-bold cursor-pointer"
                  >
                    Kebijakan Privasi
                  </button>{' '}
                  Tusko.
                </span>
              </label>

              <label className="flex items-start gap-2.5 cursor-pointer select-none">
                <Checkbox
                  checked={agreePromo}
                  onChange={setAgreePromo}
                  ariaLabel="Setuju terima promo"
                />
                <span className="leading-relaxed text-[11px]">
                  Kirimkan saya voucher diskon 15% dan info rilis produk terbaru via WhatsApp &amp; Email.
                </span>
              </label>
            </div>

            {/* Action Submit Button */}
            <TurnstileWidget
              ref={turnstileRef}
              action="register"
              onVerify={setTurnstileToken}
              onExpire={() => setTurnstileToken(null)}
            />
            <button 
              type="submit" 
              disabled={isLoading}
              className="w-full bg-black hover:bg-neutral-800 disabled:bg-neutral-400 text-white font-sport font-black text-xs sm:text-sm uppercase tracking-wider py-4 px-6 flex items-center justify-between transition-colors shadow-sm mt-3 cursor-pointer"
            >
              {isLoading ? (
                <>
                  <span className="flex items-center gap-2">
                    <Loader2 size={16} className="animate-spin" />
                    <span>MENDAFTARKAN AKUN...</span>
                  </span>
                  <span className="text-base">&rarr;</span>
                </>
              ) : (
                <>
                  <span>BUAT AKUN TUSKO CLUB</span>
                  <span className="text-base">&rarr;</span>
                </>
              )}
            </button>
          </form>

        </div>

        {/* Login Link Box */}
        <div className="mt-6 text-center text-xs text-neutral-600 bg-white p-4 border border-neutral-300">
          Sudah memiliki akun terdaftar?{' '}
          <button 
            type="button"
            onClick={onNavigateLogin} 
            className="font-bold text-black underline uppercase ml-1 hover:text-neutral-700 cursor-pointer"
          >
            Masuk di Sini &rarr;
          </button>
        </div>
      </main>

      {/* 4. Minimal Footer */}
      <footer className="bg-white border-t border-neutral-200 py-6 text-center text-xs text-neutral-500">
        <div className="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px]">
          <div>&copy; {new Date().getFullYear()} Tusko. Seluruh hak cipta dilindungi.</div>
          <div className="flex gap-4">
            <button 
              type="button" 
              onClick={() => onNavigateLegal('privacy')} 
              className="hover:underline text-neutral-500 hover:text-black cursor-pointer"
            >
              Kebijakan Privasi
            </button>
            <button 
              type="button" 
              onClick={() => onNavigateLegal('terms')} 
              className="hover:underline text-neutral-500 hover:text-black cursor-pointer"
            >
              Syarat Ketentuan
            </button>
            <button 
              type="button" 
              onClick={() => onNavigateLegal('contact')} 
              className="hover:underline text-neutral-500 hover:text-black cursor-pointer"
            >
              Bantuan CS
            </button>
          </div>
        </div>
      </footer>
    </div>
  );
}
