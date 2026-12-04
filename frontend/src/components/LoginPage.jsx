import React, { useState, useRef } from 'react';
import { 
  ArrowLeft, 
  ShieldCheck, 
  Eye, 
  EyeOff, 
  AlertCircle, 
  CheckCircle2, 
  Loader2 
} from 'lucide-react';
import { authService } from '../services/authService';
import TextInput from './molecules/TextInput';
import Checkbox from './molecules/Checkbox';
import GoogleAuthButton from './molecules/GoogleAuthButton';
import TurnstileWidget from './molecules/TurnstileWidget';

export default function LoginPage({
  onLoginSuccess = () => {},
  onNavigateRegister = () => {},
  onNavigateForgotPassword = () => {},
  onBackToHome = () => {},
  onNavigateLegal = () => {},
}) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [rememberMe, setRememberMe] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');
  const [turnstileToken, setTurnstileToken] = useState(null);
  const turnstileRef = useRef(null);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setErrorMessage('');
    setSuccessMessage('');

    if (!email.trim()) {
      setErrorMessage('Alamat email atau nomor WhatsApp wajib diisi.');
      return;
    }

    if (!password) {
      setErrorMessage('Kata sandi wajib diisi.');
      return;
    }

    setIsLoading(true);

    try {
      const result = await authService.login(email, password, turnstileToken);
      const isAdmin = result.user?.role === 'admin';
      setSuccessMessage(`✓ ${result.message || 'Login Berhasil!'} Selamat datang kembali, ${result.user?.name}${isAdmin ? ' (Mengalihkan ke /admin/dashboard...)' : ''}`);
      setTimeout(() => {
        onLoginSuccess(result.user);
      }, 500);
    } catch (err) {
      setErrorMessage(err.message || 'Email atau kata sandi yang Anda masukkan tidak valid.');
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
          <ShieldCheck className="text-amber-400 shrink-0" size={15} />
          <span>LOGIN RESMI MEMBER TUSKO CLUB &bull; DISKON 15% UNTUK AKUN BARU</span>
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

          {/* Back to Store Link */}
          <button 
            type="button"
            onClick={onBackToHome}
            className="flex items-center gap-1.5 text-xs font-bold text-neutral-600 hover:text-black uppercase tracking-wider transition-colors cursor-pointer"
          >
            <ArrowLeft size={15} />
            <span>Kembali ke Toko</span>
          </button>
        </div>
      </header>

      {/* 3. Main Login Form Container */}
      <main className="max-w-md w-full mx-auto px-4 py-8 sm:py-12 flex-1 flex flex-col justify-center">
        <div className="bg-white border border-neutral-300 p-6 sm:p-8 shadow-sm">
          {/* Heading & Badge */}
          <div className="mb-6">
            <span className="inline-flex items-center gap-1.5 bg-black text-white text-[9px] font-black uppercase tracking-widest px-2.5 py-1 mb-2.5 -skew-x-6">
              <span className="text-amber-400 font-black">★</span> TUSKO CLUB MEMBER
            </span>
            <h1 className="font-sport font-black text-2xl sm:text-3xl uppercase italic tracking-tight text-black">
              MASUK KE AKUN ANDA
            </h1>
            <p className="text-xs text-neutral-500 mt-1 leading-relaxed">
              Nikmati akses instan ke riwayat transaksi, poin loyalitas, serta promo khusus member.
            </p>
          </div>

          {/* T41: Login Google (hanya bila diaktifkan admin) */}
          <GoogleAuthButton
            label="Masuk dengan Google"
            onStart={() => { setErrorMessage(''); setSuccessMessage(''); }}
          >
            {/* Divider */}
            <div className="relative flex items-center justify-center my-6">
              <div className="border-t border-neutral-200 w-full" />
              <span className="bg-white px-3 text-[10px] font-bold text-neutral-400 uppercase tracking-widest absolute">
                ATAU DENGAN EMAIL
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

          {/* Form Credentials */}
          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label 
                htmlFor="login-email" 
                className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700 mb-1"
              >
                ALAMAT EMAIL / NO. WHATSAPP *
              </label>
              <TextInput 
                type="text" 
                name="login-email" 
                required 
                placeholder="nama@email.com atau 0812xxxx" 
                value={email}
                onChange={setEmail}
              />
            </div>

            <div>
              <div className="flex items-center justify-between mb-1">
                <label 
                  htmlFor="login-password" 
                  className="block text-[11px] font-bold uppercase tracking-wider text-neutral-700"
                >
                  KATA SANDI *
                </label>
                <button 
                  type="button" 
                  onClick={onNavigateForgotPassword}
                  className="text-[11px] font-bold text-neutral-500 hover:text-black underline cursor-pointer"
                >
                  Lupa Password?
                </button>
              </div>
              <div className="relative">
                <TextInput 
                  type={showPassword ? 'text' : 'password'} 
                  name="login-password" 
                  required 
                  placeholder="••••••••" 
                  value={password}
                  onChange={setPassword}
                  className="pr-10"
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
            </div>

            {/* Remember Me Checkbox */}
            <div className="flex items-center justify-between pt-1">
              <label className="flex items-center gap-2 cursor-pointer text-xs text-neutral-600 select-none">
                <Checkbox 
                  checked={rememberMe} 
                  onChange={setRememberMe}
                  ariaLabel="Ingat saya di perangkat ini"
                />
                <span>Ingat saya di perangkat ini</span>
              </label>
            </div>

            {/* Submit Button */}
            <TurnstileWidget
              ref={turnstileRef}
              action="login"
              onVerify={setTurnstileToken}
              onExpire={() => setTurnstileToken(null)}
            />
            <button 
              type="submit" 
              disabled={isLoading}
              className="w-full bg-black hover:bg-neutral-800 disabled:bg-neutral-400 text-white font-sport font-black text-xs sm:text-sm uppercase tracking-wider py-3.5 px-6 flex items-center justify-between transition-colors shadow-sm mt-2 cursor-pointer"
            >
              {isLoading ? (
                <>
                  <span className="flex items-center gap-2">
                    <Loader2 size={16} className="animate-spin" />
                    <span>MEMVERIFIKASI...</span>
                  </span>
                  <span className="text-base">&rarr;</span>
                </>
              ) : (
                <>
                  <span>MASUK SEKARANG</span>
                  <span className="text-base">&rarr;</span>
                </>
              )}
            </button>
          </form>
        </div>

        {/* Registration CTA Box */}
        <div className="mt-6 bg-black text-white p-5 sm:p-6 border border-neutral-800 text-center space-y-3">
          <div className="w-8 h-8 bg-amber-500 text-black flex items-center justify-center font-sport font-black text-base mx-auto -skew-x-6">
            ★
          </div>
          <div>
            <h3 className="font-sport font-black text-base uppercase tracking-wide text-white">
              BELUM MEMILIKI AKUN?
            </h3>
            <p className="text-xs text-neutral-400 mt-1 max-w-xs mx-auto leading-relaxed">
              Gabung Tusko Club gratis. Dapatkan <span className="text-amber-400 font-bold">voucher diskon 15%</span> untuk pesanan perdana Anda.
            </p>
          </div>
          <button 
            type="button"
            onClick={onNavigateRegister}
            className="inline-block w-full sm:w-auto bg-white hover:bg-neutral-200 text-black font-sport font-bold text-xs uppercase tracking-wider py-3 px-6 transition-colors cursor-pointer"
          >
            DAFTAR MEMBER GRATIS &rarr;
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
              Syarat Ketentuan Akun
            </button>
            <button 
              type="button" 
              onClick={() => onNavigateLegal('contact')} 
              className="hover:underline text-neutral-500 hover:text-black cursor-pointer"
            >
              Bantuan
            </button>
          </div>
        </div>
      </footer>
    </div>
  );
}
