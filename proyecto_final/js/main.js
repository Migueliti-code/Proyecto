document.addEventListener('DOMContentLoaded', () => {
  const postsGrid = document.getElementById('postsGrid');
  const orderSelect = document.getElementById('orderSelect');
  const authorSearch = document.getElementById('authorSearch');
  const categoryFilter = document.getElementById('categoryFilter');
  const openPostBtn = document.getElementById('openPostBtn');
  const darkToggle = document.getElementById('darkToggle');
  const logoImg = document.getElementById('siteLogo');

  function closeModalById(id) {
    const m = document.getElementById(id);
    if (m) m.style.display = 'none';
  }
  window.closeModal = closeModalById;

  // ===============================
  // CARGAR POSTS
  // ===============================
  async function loadPosts() {
    let url = `actions/fetch_posts.php?order=${orderSelect?.value || 'recent'}`;
    if (authorSearch?.value) url += `&author=${encodeURIComponent(authorSearch.value.trim())}`;
    if (categoryFilter?.value) url += `&category=${encodeURIComponent(categoryFilter.value)}`;

    try {
      const res = await fetch(url, { credentials: 'include' });
      if (!res.ok) throw new Error('Error cargando posts');
      const html = await res.text();
      postsGrid.innerHTML = html;

      attachHandlers();
    } catch (e) {
      console.error(e);
      postsGrid.innerHTML = '<p class="error">Error al cargar publicaciones.</p>';
    }
  }

  orderSelect?.addEventListener('change', loadPosts);
  authorSearch?.addEventListener('input', () => setTimeout(loadPosts, 300));
  categoryFilter?.addEventListener('change', loadPosts);
  openPostBtn?.addEventListener('click', () => document.getElementById('postModal').style.display = 'flex');

  // ===============================
  // MODO OSCURO
  // ===============================
  darkToggle?.addEventListener('click', () => {
    document.documentElement.classList.toggle('dark');
    const isDark = document.documentElement.classList.contains('dark');
    localStorage.setItem('dark', isDark ? '1' : '0');
    if (logoImg)
      logoImg.src = isDark && logoImg.dataset.dark ? logoImg.dataset.dark : logoImg.dataset.light;
  });
  if (localStorage.getItem('dark') === '1') {
    document.documentElement.classList.add('dark');
    if (logoImg && logoImg.dataset.dark) logoImg.src = logoImg.dataset.dark;
  }

  // ===============================
  // ATTACH HANDLERS
  // ===============================
  function attachHandlers() {
    // -------------------
// LIKES
// -------------------
document.querySelectorAll('.like-btn').forEach(btn => {
  const postId = btn.dataset.id;

  btn.onclick = async () => {
    const fd = new FormData();
    fd.append('post_id', postId);
    try {
      const res = await fetch('actions/like_post.php', {
        method: 'POST',
        body: fd,
        credentials: 'include'
      });
      const data = await res.json();
      if (data.ok) {
        const cnt = document.querySelector(`.likes-count[data-id="${postId}"]`);
        if (cnt) cnt.textContent = data.likes;

        // aplicar solo si se da like
        const wasLiked = btn.classList.contains('liked');
        btn.classList.toggle('liked', data.liked);

        if (!wasLiked && data.liked) {
          btn.classList.add('pop');
          setTimeout(() => btn.classList.remove('pop'), 200);
        }
      } else showToast(data.message || 'Error al dar like');
    } catch (e) {
      console.error(e);
      showToast('Error de red');
    }
  };
});


    // -------------------
    // EDIT POST
    // -------------------
    document.querySelectorAll('.edit-btn').forEach(btn => {
      btn.onclick = () => {
        const id = btn.dataset.id;
        const card = document.querySelector(`.post-card[data-id="${id}"]`);
        const body = card.querySelector('.post-body').textContent.trim();
        document.getElementById('editPostId').value = id;
        document.getElementById('editPostContent').value = body;
        document.getElementById('editPostModal').style.display = 'flex';
      };
    });

    document.getElementById('saveEditBtn')?.addEventListener('click', async () => {
      const id = document.getElementById('editPostId').value;
      const content = document.getElementById('editPostContent').value.trim();
      if (!id || !content) return showToast('Contenido vacío');
      const fd = new FormData();
      fd.append('post_id', id);
      fd.append('content', content);
      const res = await fetch('actions/update_post.php', {
        method: 'POST',
        body: fd,
        credentials: 'include'
      });
      if (res.status === 204) {
        loadPosts();
        closeModalById('editPostModal');
      } else showToast('No se pudo actualizar');
    });

    // -------------------
    // DELETE POST
    // -------------------
    document.querySelectorAll('.delete-btn').forEach(btn => {
      btn.onclick = () => {
        window.postToDeleteId = btn.dataset.id;
        document.getElementById('deletePostModal').style.display = 'flex';
      };
    });
    document.getElementById('confirmDeleteBtn')?.addEventListener('click', async () => {
      if (!window.postToDeleteId) return;
      const fd = new FormData();
      fd.append('post_id', window.postToDeleteId);
      const res = await fetch('actions/delete_post.php', {
        method: 'POST',
        body: fd,
        credentials: 'include'
      });
      if (res.status === 204) {
        loadPosts();
        closeModalById('deletePostModal');
        showToast('Post eliminado correctamente', 'success');
      } else showToast('No se pudo eliminar');
    });

    // -------------------
    // IMAGES CLICK (arreglado)
    // -------------------
    document.querySelectorAll('.post-images img.thumb').forEach(img => {
      img.onclick = () => {
        const card = img.closest('.post-card');
        let imgs = [];
        try {
          imgs = JSON.parse(card.dataset.images || '[]');
        } catch {
          imgs = [img.dataset.full];
        }
        imgs = imgs.map(x => '/' + x.replace(/^\/+/, ''));
        const idx = imgs.indexOf(img.dataset.full);
        openImageModal(imgs, idx >= 0 ? idx : 0);
      };
    });

    document.querySelectorAll('.more-overlay').forEach(ov => {
      ov.onclick = () => {
        const card = ov.closest('.post-card');
        let imgs = [];
        try {
          imgs = JSON.parse(card.dataset.images || '[]');
        } catch {
          imgs = [];
        }
        imgs = imgs.map(x => '/' + x.replace(/^\/+/, ''));
        openImageModal(imgs, 0);
      };
    });

    // -------------------
    // COMMENTS
    // -------------------
    document.querySelectorAll('.comments-panel').forEach(panel => {
      const postId = panel.dataset.post;

      const sendBtn = panel.querySelector('.send-comment');
      sendBtn?.addEventListener('click', async () => {
        const ta = panel.querySelector('.new-comment');
        const text = ta.value.trim();
        if (!text) return showToast('Escribe un comentario');
        const fd = new FormData();
        fd.append('post_id', postId);
        fd.append('content', text);
        try {
          const res = await fetch('actions/comment_create.php', {
            method: 'POST',
            body: fd,
            credentials: 'include'
          });
          const data = await res.json();
          if (data.ok) loadPosts();
          else showToast('Error al comentar');
        } catch (e) {
          showToast('Error de red');
          console.error(e);
        }
      });

      // eliminar comentario (con confirm estilizado)
      panel.querySelectorAll('.comment-delete').forEach(btn => {
        btn.onclick = async () => {
          const id = btn.dataset.id;
          if (!(await confirmStyled('¿Eliminar este comentario?'))) return;
          const fd = new FormData();
          fd.append('comment_id', id);
          const res = await fetch('actions/comment_delete.php', {
            method: 'POST',
            body: fd,
            credentials: 'include'
          });
          if (res.status === 204) loadPosts();
          else showToast('No se pudo eliminar');
        };
      });
    });
  }

  // ===============================
  // IMAGE MODAL
  // ===============================
  function openImageModal(imgs, startIndex = 0) {
    if (!imgs || imgs.length === 0) return;
    let idx = startIndex;

    const modal = document.createElement('div');
    modal.className = 'image-modal';
    modal.innerHTML = `
      <div class="image-modal-inner">
        <button class="nav prev">‹</button>
        <img class="modal-img" src="${imgs[idx]}" />
        <button class="nav next">›</button>
        <button class="close">×</button>
      </div>
    `;
    document.body.appendChild(modal);

    const imgEl = modal.querySelector('.modal-img');
    const prev = modal.querySelector('.prev');
    const next = modal.querySelector('.next');
    const close = modal.querySelector('.close');

    function updateImage() {
      imgEl.src = imgs[idx];
    }

    prev.onclick = () => { idx = (idx - 1 + imgs.length) % imgs.length; updateImage(); };
    next.onclick = () => { idx = (idx + 1) % imgs.length; updateImage(); };
    close.onclick = () => modal.remove();

    modal.onclick = e => { if (e.target === modal) modal.remove(); };

    document.addEventListener('keydown', function esc(e) {
      if (e.key === 'Escape') modal.remove();
      if (e.key === 'ArrowRight') { idx = (idx + 1) % imgs.length; updateImage(); }
      if (e.key === 'ArrowLeft') { idx = (idx - 1 + imgs.length) % imgs.length; updateImage(); }
    });

    // arrastrar izquierda/derecha para cambiar imagen
    let startX = 0;
    imgEl.addEventListener('mousedown', e => startX = e.clientX);
    imgEl.addEventListener('mouseup', e => {
      const diff = e.clientX - startX;
      if (Math.abs(diff) > 50) {
        if (diff > 0) idx = (idx - 1 + imgs.length) % imgs.length;
        else idx = (idx + 1) % imgs.length;
        updateImage();
      }
    });

    // doble clic para fullscreen
    imgEl.addEventListener('dblclick', () => {
      if (!document.fullscreenElement) imgEl.requestFullscreen().catch(console.error);
      else document.exitFullscreen().catch(console.error);
    });
  }

  // ===============================
  // PREVIEW NUEVAS IMÁGENES
  // ===============================
  const fileInput = document.getElementById('postImagesInput');
  const preview = document.getElementById('imagePreview');
  if (fileInput && preview) {
    fileInput.addEventListener('change', e => {
      preview.innerHTML = '';
      const files = Array.from(e.target.files).slice(0, 8);
      files.forEach(file => {
        const fr = new FileReader();
        fr.onload = () => {
          const img = document.createElement('img');
          img.src = fr.result;
          img.className = 'preview-thumb';
          preview.appendChild(img);
        };
        fr.readAsDataURL(file);
      });
    });
  }

  loadPosts();
});

// ===============================
// TOAST + CONFIRM STYLED
// ===============================
function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  document.body.appendChild(toast);
  setTimeout(() => toast.classList.add('show'), 100);
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 400);
  }, 3000);
}

function confirmStyled(msg) {
  return new Promise(resolve => {
    const modal = document.createElement('div');
    modal.className = 'confirm-modal';
    modal.innerHTML = `
      <div class="confirm-box">
        <p>${msg}</p>
        <button class="ok">Eliminar</button>
        <button class="cancel">Cancelar</button>
      </div>
    `;
    document.body.appendChild(modal);
    modal.querySelector('.ok').onclick = () => { modal.remove(); resolve(true); };
    modal.querySelector('.cancel').onclick = () => { modal.remove(); resolve(false); };
  });
}




