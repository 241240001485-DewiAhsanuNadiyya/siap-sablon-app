import { defineStore } from 'pinia';
import api from '../services/api';

function storedUser() {
    try {
        return JSON.parse(localStorage.getItem('dsp_user') || 'null');
    } catch {
        localStorage.removeItem('dsp_user');
        return null;
    }
}

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: storedUser(),
        token: localStorage.getItem('dsp_token') || null,
    }),
    getters: {
        isAuthenticated: (state) => !!state.token,
        isOfficeRole: (state) => ['owner', 'admin'].includes(state.user?.role),
    },
    actions: {
        setSession(user, token) {
            this.user = user;
            this.token = token;
            localStorage.setItem('dsp_user', JSON.stringify(user));
            localStorage.setItem('dsp_token', token);
        },
        async loginOffice(username, password) {
            const { data } = await api.post('/auth/login', {
                username,
                password,
            });
            this.setSession(data.user, data.token);
            return data;
        },
        async loginGoogle(code) {
            const { data } = await api.post('/auth/google/exchange', { code });
            this.setSession(data.user, data.token);
            return data;
        },
    
        async loginWorkshop(userId, pin) {
            const { data } = await api.post('/auth/login-pin', { user_id: userId, pin });
            this.setSession(data.user, data.token);
            return data;
        },
        async logout() {
            try {
                await api.post('/auth/logout');
            } catch (_) {}
            this.user = null;
            this.token = null;
            localStorage.removeItem('dsp_user');
            localStorage.removeItem('dsp_token');
        },
    },
});