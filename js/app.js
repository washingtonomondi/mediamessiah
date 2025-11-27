// js/app.js - Authentication functions
const auth = {
    currentUser: null,
    isLoggedIn: false,

    handleLogin: async (username, password) => {
        try {
            const response = await fetch('/api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username, password })
            });

            const data = await response.json();

            if (data.success) {
                localStorage.setItem('currentUser', JSON.stringify(data.user));
                localStorage.setItem('isLoggedIn', 'true');
                auth.currentUser = data.user;
                auth.isLoggedIn = true;
                
                return { success: true, user: data.user };
            } else {
                return { success: false, message: data.message };
            }
        } catch (error) {
            console.error('Login error:', error);
            return { success: false, message: 'Network error occurred' };
        }
    },

    handleSignup: async (username, password, email, role = 'user') => {
        try {
            const response = await fetch('/api/register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username, password, email, role })
            });

            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Signup error:', error);
            return { success: false, message: 'Network error occurred' };
        }
    },

    handleLogout: async () => {
        try {
            await fetch('/api/logout.php', { method: 'POST' });
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            auth.currentUser = null;
            auth.isLoggedIn = false;
            localStorage.removeItem('currentUser');
            localStorage.removeItem('isLoggedIn');
            window.location.href = '/login.php';
        }
    }
};

// Video upload functions
const app = {
    handleFileUpload: async (file, title, description, userId) => {
        try {
            const formData = new FormData();
            formData.append('video', file);
            formData.append('title', title);
            formData.append('description', description);
            formData.append('user_id', userId);

            const response = await fetch('/api/upload.php', {
                method: 'POST',
                body: formData
            });

            return await response.json();
        } catch (error) {
            console.error('Upload error:', error);
            return { success: false, message: 'Upload failed' };
        }
    }
};

// Admin functions
const admin = {
    users: [],

    loadUsers: async () => {
        try {
            const response = await fetch('/api/users.php');
            const data = await response.json();
            
            if (data.success) {
                admin.users = data.users;
                return { success: true, users: data.users };
            }
            return data;
        } catch (error) {
            console.error('Load users error:', error);
            return { success: false, message: 'Failed to load users' };
        }
    },

    editUser: async (userId, userData) => {
        try {
            const response = await fetch('/api/users.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    user_id: userId,
                    ...userData 
                })
            });

            return await response.json();
        } catch (error) {
            console.error('Edit user error:', error);
            return { success: false, message: 'Failed to update user' };
        }
    },

    deleteUser: async (userId) => {
        try {
            const response = await fetch('/api/users.php', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ user_id: userId })
            });

            return await response.json();
        } catch (error) {
            console.error('Delete user error:', error);
            return { success: false, message: 'Failed to delete user' };
        }
    }
};