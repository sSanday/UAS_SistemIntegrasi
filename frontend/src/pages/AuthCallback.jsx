import React, { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Loader2 } from 'lucide-react';

const AuthCallback = () => {
  const [searchParams] = useSearchParams();
  const [error, setError] = useState(null);

  useEffect(() => {
    const token = searchParams.get('token');
    const userJson = searchParams.get('user');

    if (token && userJson) {
      try {
        localStorage.setItem('wms_token', token);
        localStorage.setItem('wms_user', decodeURIComponent(userJson));
        // Force refresh so App component state loads token and displays dashboard layout
        window.location.href = '/';
      } catch (err) {
        console.error('Failed to parse auth data', err);
        setError('Gagal memproses data autentikasi.');
      }
    } else {
      const errorParam = searchParams.get('error');
      let errorMsg = 'Autentikasi gagal atau dibatalkan.';
      if (errorParam === 'account_inactive') {
        errorMsg = 'Akun Anda tidak aktif. Silakan hubungi admin.';
      } else if (errorParam === 'token_exchange_failed') {
        errorMsg = 'Gagal melakukan pertukaran token dengan Google.';
      } else if (errorParam === 'user_info_failed') {
        errorMsg = 'Gagal mengambil informasi profil dari Google.';
      } else if (errorParam === 'email_not_provided') {
        errorMsg = 'Google tidak menyediakan alamat email untuk akun ini.';
      }
      setError(errorMsg);
    }
  }, [searchParams]);

  return (
    <div style={{ display: 'flex', height: '100vh', background: 'var(--bg-base)', color: 'var(--text-primary)', alignItems: 'center', justifyContent: 'center' }}>
      <div className="glass-panel" style={{ width: '400px', padding: '2.5rem', borderRadius: '16px', textAlign: 'center', boxShadow: 'var(--shadow-lg)' }}>
        {error ? (
          <div>
            <h3 style={{ color: 'var(--danger)', marginBottom: '1rem' }}>Login Gagal</h3>
            <p style={{ color: 'var(--text-secondary)', marginBottom: '1.5rem', fontSize: '0.95rem' }}>{error}</p>
            <button 
              onClick={() => window.location.href = '/login'}
              style={{ padding: '0.8rem 1.5rem', background: 'var(--primary)', color: 'white', border: 'none', borderRadius: '8px', cursor: 'pointer', fontWeight: '600' }}
            >
              Kembali ke Login
            </button>
          </div>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '1.2rem' }}>
            <Loader2 size={48} color="var(--primary)" style={{ animation: 'spin 1s linear infinite' }} />
            <style>{`
              @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
              }
            `}</style>
            <h3>Menyelesaikan Autentikasi...</h3>
            <p style={{ color: 'var(--text-secondary)', fontSize: '0.9rem' }}>Harap tunggu sebentar selagi kami mengonfigurasi sesi Anda.</p>
          </div>
        )}
      </div>
    </div>
  );
};

export default AuthCallback;
