"use client";

import React, { createContext, useState, useContext, useEffect } from 'react';
import { authService } from '@/src/services/authService';
import { profileService } from '@/src/services/profileService';
import { guestSponsorService } from '@/src/services/guestSponsorService';
import api from '@/src/services/api';

const AuthContext = createContext();

export const AuthProvider = ({ children }) => {
    // 🔥 Inisialisasi user langsung dari localStorage agar saat refresh TIDAK flicker ke tampilan login
    const [user, setUser] = useState(() => {
        if (typeof window !== 'undefined') {
            try {
                const token = localStorage.getItem('token');
                const storedUser = localStorage.getItem('user');
                if (token && storedUser) {
                    api.defaults.headers.common['Authorization'] = `Bearer ${token}`;
                    return JSON.parse(storedUser);
                }
            } catch (e) {
                console.error('Error reading stored user:', e);
            }
        }
        return null;
    });

    const [loading, setLoading] = useState(() => {
        if (typeof window !== 'undefined') {
            return !!localStorage.getItem('token');
        }
        return false;
    });

    const setAuthUser = (userData) => {
        setUser(userData);
        if (userData) {
            localStorage.setItem('user', JSON.stringify(userData));
        } else {
            localStorage.removeItem('user');
        }
    };

    // 🔥 LOGIN UNTUK MEMBER (username + password)
    const login = async (username, password) => {
        setLoading(true);
        try {
            const response = await api.post('/auth/login', { 
                username, 
                password 
            });
            
            const { token, user: userData } = response.data.data || response.data;
            
            // Simpan token
            localStorage.setItem('token', token);
            api.defaults.headers.common['Authorization'] = `Bearer ${token}`;
            
            // Ambil profile lengkap (untuk member)
            const profileRes = await profileService.getProfile();
            const profile = profileRes.data.data;
            const participant = profile.participant ?? {};
            
            const fullUser = {
                ...profile.user,
                role: profile.user?.role || 'participant',
                participant_id: participant.id,
                phone: participant.phone,
                gender: participant.gender,
                date_of_birth: participant.date_of_birth,
                address: participant.address,
                blood_type: participant.blood_type,
                jersey_size: participant.jersey_size,
                emergency_contact: participant.emergency_contact,
                emergency_phone: participant.emergency_phone,
                medical_conditions: participant.medical_conditions,
                membership_type: participant.membership_type,
                membership_start_date: participant.membership_start_date,
                membership_end_date: participant.membership_end_date,
                is_active: participant.is_active,
                hash_id: participant.hash_id,
            };
            
            setUser(fullUser);
            localStorage.setItem('user', JSON.stringify(fullUser));
            
            return fullUser;
            
        } catch (error) {
            const message = error.response?.data?.message || 'Username atau password salah.';
            throw new Error(message);
        } finally {
            setLoading(false);
        }
    };

    // 🔥 LOGIN UNTUK GUEST SPONSOR (username + password)
    const loginGuestSponsor = async (username, password) => {
        setLoading(true);
        try {
            const response = await guestSponsorService.login(username, password);
            const { token, user: userData } = response.data.data || response.data;
            
            // Simpan token
            localStorage.setItem('token', token);
            localStorage.setItem('role', 'guest_sponsor');
            api.defaults.headers.common['Authorization'] = `Bearer ${token}`;
            
            // 🔥 Guest sponsor tidak punya participant, langsung pakai data dari response
            const fullUser = {
                ...userData,
                role: 'guest_sponsor',
                membership_type: null,
                membership_start_date: null,
                membership_end_date: null,
                is_active: userData.is_active ?? true,
            };
            
            setUser(fullUser);
            localStorage.setItem('user', JSON.stringify(fullUser));
            
            return fullUser;
            
        } catch (error) {
            const message = error.response?.data?.message || 'Username atau password salah.';
            throw new Error(message);
        } finally {
            setLoading(false);
        }
    };

    // 🔥 CEK TOKEN SAAT MOUNT
    useEffect(() => {
        const token = localStorage.getItem('token');
        const role = localStorage.getItem('role');
        const storedUser = localStorage.getItem('user');
        
        if (token) {
            api.defaults.headers.common['Authorization'] = `Bearer ${token}`;
            
            // Refresh data profil di background tanpa memblokir tampilan UI
            if (role === 'guest_sponsor') {
                guestSponsorService.getProfile()
                    .then(res => {
                        const userData = res.data.data;
                        const fullUser = {
                            ...userData,
                            role: 'guest_sponsor',
                        };
                        setUser(fullUser);
                        localStorage.setItem('user', JSON.stringify(fullUser));
                    })
                    .catch((err) => {
                        if (err.response?.status === 401) {
                            localStorage.removeItem('token');
                            localStorage.removeItem('user');
                            localStorage.removeItem('role');
                            delete api.defaults.headers.common['Authorization'];
                            setUser(null);
                        }
                    })
                    .finally(() => setLoading(false));
            } else {
                profileService.getProfile()
                    .then(res => {
                        const profile = res.data.data;
                        const participant = profile.participant ?? {};
                        const fullUser = {
                            ...profile.user,
                            role: profile.user?.role || 'participant',
                            participant_id: participant.id,
                            phone: participant.phone,
                            gender: participant.gender,
                            date_of_birth: participant.date_of_birth,
                            address: participant.address,
                            blood_type: participant.blood_type,
                            jersey_size: participant.jersey_size,
                            emergency_contact: participant.emergency_contact,
                            emergency_phone: participant.emergency_phone,
                            medical_conditions: participant.medical_conditions,
                            membership_type: participant.membership_type,
                            membership_start_date: participant.membership_start_date,
                            membership_end_date: participant.membership_end_date,
                            is_active: participant.is_active,
                            hash_id: participant.hash_id,
                        };
                        setUser(fullUser);
                        localStorage.setItem('user', JSON.stringify(fullUser));
                    })
                    .catch((err) => {
                        if (err.response?.status === 401) {
                            localStorage.removeItem('token');
                            localStorage.removeItem('user');
                            localStorage.removeItem('role');
                            delete api.defaults.headers.common['Authorization'];
                            setUser(null);
                        }
                    })
                    .finally(() => setLoading(false));
            }
        }
    }, []);

    // 🔥 LOGOUT
    const logout = () => {
        authService.logout().catch(() => {});
        guestSponsorService.logout?.().catch(() => {});
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        localStorage.removeItem('role');
        delete api.defaults.headers.common['Authorization'];
        setUser(null);
    };

    useEffect(() => {
        const handleAuthLogout = () => {
            logout();
        };
        const handleUserUpdated = (e) => {
            if (e.detail?.user) {
                setUser(e.detail.user);
            }
        };

        window.addEventListener('auth:logout', handleAuthLogout);
        window.addEventListener('user-updated', handleUserUpdated);

        return () => {
            window.removeEventListener('auth:logout', handleAuthLogout);
            window.removeEventListener('user-updated', handleUserUpdated);
        };
    }, []);

    return (
        <AuthContext.Provider value={{
            user,
            loading,
            login,
            loginGuestSponsor,
            logout,
            setAuthUser,
            isLoggedIn: !!user,
        }}>
            {children}
        </AuthContext.Provider>
    );
};

export const useAuth = () => {
    const context = useContext(AuthContext);
    if (!context) throw new Error('useAuth harus digunakan di dalam AuthProvider');
    return context;
};
