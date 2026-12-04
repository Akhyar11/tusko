import React, { useEffect, useState } from 'react';
import { authService } from '../../services/authService';
import { getCartSessionId } from '../../services/cartService';

/**
 * Molecule: GoogleAuthButton (T41.6)
 * Tombol OAuth Google nyata; hanya tampil bila admin mengaktifkan Login Google.
 */
export default function GoogleAuthButton({ label, onStart = () => {}, children = null }) {
  const [enabled, setEnabled] = useState(false);

  useEffect(() => {
    let active = true;
    authService.getAuthConfig()
      .then((cfg) => { if (active) setEnabled(Boolean(cfg?.google_enabled)); })
      .catch(() => {});
    return () => { active = false; };
  }, []);

  if (!enabled) return null;

  const handleClick = () => {
    onStart();
    const redirectUri = `${window.location.origin}/auth/callback`;
    window.location.href = authService.googleRedirectUrl(redirectUri, getCartSessionId());
  };

  return (
    <>
      <div className="space-y-2.5 mb-5">
        <button
          type="button"
          onClick={handleClick}
          className="w-full bg-white hover:bg-neutral-50 border border-neutral-300 text-neutral-800 font-bold text-xs py-2.5 px-4 flex items-center justify-center gap-2.5 transition-colors cursor-pointer rounded-none"
        >
          <svg className="w-4 h-4" viewBox="0 0 24 24">
            <path fill="#EA4335" d="M12 5c1.54 0 2.93.56 4.02 1.48l3.01-3.01C17.21 1.77 14.77 1 12 1 7.39 1 3.52 3.82 1.83 7.85l3.66 2.84C6.38 7.39 8.94 5 12 5z" />
            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58l3.68 2.86c2.15-1.99 3.74-4.92 3.74-8.68z" />
            <path fill="#FBBC05" d="M5.49 14.69c-.24-.73-.38-1.5-.38-2.31 0-.81.14-1.58.38-2.31L1.83 7.23C.66 9.57 0 12.19 0 15c0 2.81.66 5.43 1.83 7.77l3.66-2.84z" />
            <path fill="#34A853" d="M12 23c3.24 0 5.95-1.08 7.93-2.91l-3.68-2.86c-1.08.73-2.46 1.16-4.25 1.16-3.06 0-5.62-2.39-6.51-5.69L1.83 15.54C3.52 19.57 7.39 23 12 23z" />
          </svg>
          <span>{label}</span>
        </button>
      </div>
      {children}
    </>
  );
}
