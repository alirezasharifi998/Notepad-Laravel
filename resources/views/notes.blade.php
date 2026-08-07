<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOTEPAD__</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>

    <div class="wrap">
        <div class="brand">
            <h1>note<span>pad</span>_</h1>
            <div id="who"></div>
        </div>

        <!-- AUTH -->
        <div id="auth-screen" class="auth-box">
            <div class="auth-tabs">
                <button type="button" id="tab-login" class="active">Log in</button>
                <button type="button" id="tab-register">Register</button>
            </div>

            <form id="login-form">
                <label>Email</label>
                <input type="email" id="login-email" required>
                <label>Password</label>
                <input type="password" id="login-password" required>
                <button class="btn" type="submit">Log in</button>
                <div class="error-msg" id="login-error"></div>
            </form>

            <form id="register-form" class="hidden">
                <label>Name</label>
                <input type="text" id="reg-name" required>
                <label>Email</label>
                <input type="email" id="reg-email" required>
                <label>Password</label>
                <input type="password" id="reg-password" required minlength="8">
                <label>Repeat Password</label>
                <input type="password" id="reg-password-confirm" required minlength="8">
                <button class="btn" type="submit">Create account</button>
                <div class="error-msg" id="register-error"></div>
            </form>
        </div>

        <!-- NOTES -->
        <div id="notes-screen" class="hidden">
            <div class="toolbar">
                <h2 id="notes-heading">Your notes</h2>
                <button type="button" class="btn small" id="new-note-btn">+ New note</button>
            </div>
            <div id="notes-list"></div>
            <div class="empty hidden" id="empty-state">
                <span class="arrow">&rarr;</span> No notes yet. Create your first one above.
            </div>
        </div>
    </div>

    <!-- MODAL: create/edit note -->
    <div class="overlay" id="note-overlay">
        <div class="modal">
            <h3 id="modal-title">New note</h3>
            <form id="note-form">
                <input type="hidden" id="note-id">
                <label>Title</label>
                <input type="text" id="note-title" required maxlength="255">
                <label>Description</label>
                <textarea id="note-description"></textarea>
                <label>Status</label>
                <select id="note-status">
                    <option value="pending">Pending</option>
                    <option value="completed">Completed</option>
                </select>
                <div class="error-msg" id="note-error"></div>
                <div class="modal-actions">
                    <button type="button" class="btn secondary" id="note-cancel">Cancel</button>
                    <button type="submit" class="btn" id="note-save">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: delete confirmation -->
    <div class="overlay" id="delete-overlay">
        <div class="modal">
            <h3>Delete note</h3>
            <p class="modal-text">This action cannot be undone. Are you sure you want to delete this note?</p>
            <div class="modal-actions">
                <button type="button" class="btn secondary" id="delete-cancel">Cancel</button>
                <button type="button" class="btn danger" id="delete-confirm">Delete</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast"></div>

    <script>
        const API = '/api/v1';
        let token = localStorage.getItem('notepad_token');
        let currentUser = JSON.parse(localStorage.getItem('notepad_user') || 'null');

        const $ = (id) => document.getElementById(id);

        function showToast(msg) {
            const t = $('toast');
            t.textContent = msg;
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 2000);
        }

        async function api(path, opts = {}) {
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
            };
            const res = await fetch(`${API}${path}`, { ...opts, headers });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const err = new Error(data.message || 'Request failed');
                err.status = res.status;
                err.errors = data.errors;
                throw err;
            }
            return data;
        }

        /* ---------- AUTH ---------- */

        $('tab-login').onclick = () => {
            $('tab-login').classList.add('active');
            $('tab-register').classList.remove('active');
            $('login-form').classList.remove('hidden');
            $('register-form').classList.add('hidden');
        };
        $('tab-register').onclick = () => {
            $('tab-register').classList.add('active');
            $('tab-login').classList.remove('active');
            $('register-form').classList.remove('hidden');
            $('login-form').classList.add('hidden');
        };

        $('login-form').onsubmit = async (e) => {
            e.preventDefault();
            $('login-error').textContent = '';
            try {
                const data = await api('/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({
                        email: $('login-email').value,
                        password: $('login-password').value,
                    }),
                });
                setSession(data.data.token, data.data.user);
            } catch (err) {
                $('login-error').textContent = err.status === 401
                    ? 'Incorrect email or password.'
                    : (err.errors ? Object.values(err.errors).flat().join(' ') : err.message);
            }
        };

        $('register-form').onsubmit = async (e) => {
            e.preventDefault();
            $('register-error').textContent = '';
            try {
                const data = await api('/auth/register', {
                    method: 'POST',
                    body: JSON.stringify({
                        name: $('reg-name').value,
                        email: $('reg-email').value,
                        password: $('reg-password').value,
                        repeat_password: $('reg-password-confirm').value,
                    }),
                });
                setSession(data.data.token, data.data.user);
            } catch (err) {
                $('register-error').textContent = err.errors
                    ? Object.values(err.errors).flat().join(' ')
                    : err.message;
            }
        };

        function setSession(t, user) {
            token = t;
            currentUser = user;
            localStorage.setItem('notepad_token', t);
            localStorage.setItem('notepad_user', JSON.stringify(user));
            renderAuthState();
            loadNotes();
        }

        async function logout() {
            try { await api('/auth/logout', { method: 'POST' }); } catch (e) { /* token may already be invalid */ }
            token = null;
            currentUser = null;
            localStorage.removeItem('notepad_token');
            localStorage.removeItem('notepad_user');
            renderAuthState();
        }

        function renderAuthState() {
            if (token) {
                $('auth-screen').classList.add('hidden');
                $('notes-screen').classList.remove('hidden');
                $('who').innerHTML = (currentUser ? `<span class="who-box">${escapeHtml(currentUser.name)}</span>` : '') +
                    `<button id="logout-btn">log out</button>`;
                $('logout-btn').onclick = logout;
            } else {
                $('auth-screen').classList.remove('hidden');
                $('notes-screen').classList.add('hidden');
                $('who').innerHTML = '';
            }
        }

        /* ---------- NOTES ---------- */

        async function loadNotes() {
            try {
                const { data } = await api('/notes');
                renderNotes(data);
            } catch (err) {
                if (err.status === 401) { logout(); }
            }
        }

        function renderNotes(notes) {
            const list = $('notes-list');
            list.innerHTML = '';
            $('empty-state').classList.toggle('hidden', notes.length > 0);

            notes.forEach((note) => {
                const el = document.createElement('div');
                el.className = 'note';
                el.innerHTML = `
            <div class="note-head">
                <p class="note-title">${escapeHtml(note.title)}</p>
                <span class="status-tag ${note.status}">${note.status}</span>
            </div>
            ${note.description ? `<p class="note-desc">${escapeHtml(note.description)}</p>` : ''}
            <div class="note-actions">
                <button class="edit">Edit</button>
                <button class="del">Delete</button>
            </div>
        `;
                el.querySelector('.edit').onclick = () => openNoteModal(note.id);
                el.querySelector('.del').onclick = () => deleteNote(note.id);
                list.appendChild(el);
            });
        }

        function escapeHtml(str) {
            const d = document.createElement('div');
            d.textContent = str;
            return d.innerHTML;
        }

        /* ---- modal: create / edit ---- */

        $('new-note-btn').onclick = () => openNoteModal(null);
        $('note-cancel').onclick = closeNoteModal;

        function openNoteModal(id) {
            $('note-error').textContent = '';
            $('note-form').reset();
            $('note-id').value = id || '';

            if (id) {
                $('modal-title').textContent = 'Edit note';
                api(`/notes/${id}`).then(({ data }) => {
                    $('note-title').value = data.title;
                    $('note-description').value = data.description || '';
                    $('note-status').value = data.status;
                });
            } else {
                $('modal-title').textContent = 'New note';
            }
            $('note-overlay').classList.add('open');
        }

        function closeNoteModal() {
            $('note-overlay').classList.remove('open');
        }

        $('note-form').onsubmit = async (e) => {
            e.preventDefault();
            $('note-error').textContent = '';

            const id = $('note-id').value;
            const payload = {
                title: $('note-title').value,
                description: $('note-description').value || null,
                status: $('note-status').value,
            };

            try {
                if (id) {
                    await api(`/notes/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
                    showToast('Note updated');
                } else {
                    await api('/notes', { method: 'POST', body: JSON.stringify(payload) });
                    showToast('Note created');
                }
                closeNoteModal();
                loadNotes();
            } catch (err) {
                $('note-error').textContent = err.errors
                    ? Object.values(err.errors).flat().join(' ')
                    : err.message;
            }
        };

        let pendingDeleteId = null;

        function deleteNote(id) {
            pendingDeleteId = id;
            $('delete-overlay').classList.add('open');
        }

        function closeDeleteModal() {
            pendingDeleteId = null;
            $('delete-overlay').classList.remove('open');
        }

        $('delete-cancel').onclick = closeDeleteModal;

        $('delete-confirm').onclick = async () => {
            if (!pendingDeleteId) return;
            try {
                await api(`/notes/${pendingDeleteId}`, { method: 'DELETE' });
                showToast('Note deleted');
                closeDeleteModal();
                loadNotes();
            } catch (err) {
                showToast(err.message || 'Could not delete note');
                closeDeleteModal();
            }
        };

        /* ---------- INIT ---------- */
        renderAuthState();
        if (token) loadNotes();
    </script>
</body>

</html>