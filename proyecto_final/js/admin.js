// =====================
// TOAST
// =====================
function showToast(message, type='success'){
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  document.body.appendChild(toast);
  setTimeout(()=> toast.classList.add('show'),100);
  setTimeout(()=>{
    toast.classList.remove('show');
    setTimeout(()=>toast.remove(),400);
  },3000);
}

// =====================
// MODAL CONFIRMACIÓN
// =====================
function showConfirm(message){
  return new Promise(resolve=>{
    let modal = document.getElementById('confirmModal');
    if(!modal){
      modal = document.createElement('div');
      modal.id = 'confirmModal';
      modal.innerHTML = `
        <div class="confirm-inner">
          <p class="confirm-message"></p>
          <div class="confirm-buttons">
            <button class="confirm-yes">Sí</button>
            <button class="confirm-no">No</button>
          </div>
        </div>`;
      document.body.appendChild(modal);
      modal.querySelector('.confirm-no').onclick = ()=>{ modal.style.display='none'; resolve(false); };
      modal.querySelector('.confirm-yes').onclick = ()=>{ modal.style.display='none'; resolve(true); };
    }
    modal.querySelector('.confirm-message').innerText = message;
    modal.style.display='flex';
  });
}

// =====================
// Hacer Admin
// =====================
function attachMakeAdmin(btn){
  btn.onclick = async ()=>{
    const row = btn.closest('tr');
    const email = row.cells[2].innerText;
    const fd = new FormData();
    fd.append('email', email);
    fd.append('action','make');
    try{
      const res = await fetch('actions/make_admin.php',{method:'POST',body:fd});
      const data = await res.json();
      showToast(data.message||data.error, data.ok?'success':'error');
      if(data.ok){
        row.cells[3].innerText='Sí';
        btn.innerText='Quitar Admin';
        btn.classList.remove('make-admin-btn');
        btn.classList.add('remove-admin-btn');
        attachRemoveAdmin(btn);
      }
    } catch(e){ showToast('Error de red','error'); }
  }
}

// =====================
// Quitar Admin
// =====================
function attachRemoveAdmin(btn){
  btn.onclick = async ()=>{
    const row = btn.closest('tr');
    const email = row.cells[2].innerText;
    const fd = new FormData();
    fd.append('email', email);
    fd.append('action','remove');
    try{
      const res = await fetch('actions/make_admin.php',{method:'POST',body:fd});
      const data = await res.json();
      showToast(data.message||data.error, data.ok?'success':'error');
      if(data.ok){
        row.cells[3].innerText='No';
        btn.innerText='Hacer Admin';
        btn.classList.remove('remove-admin-btn');
        btn.classList.add('make-admin-btn');
        attachMakeAdmin(btn);
      }
    } catch(e){ showToast('Error de red','error'); }
  }
}

// =====================
// Ban / Desban
// =====================
function attachBan(btn){
  btn.onclick = async ()=>{
    const row = btn.closest('tr');
    const userId = row.dataset.userid;
    const fd = new FormData();
    fd.append('user_id', userId);
    try{
      const res = await fetch('actions/banneo.php',{method:'POST',body:fd});
      const data = await res.json();
      showToast(data.message||data.error,data.ok?'success':'error');
      if(data.ok){
        row.cells[4].innerText = row.cells[4].innerText==='Sí' ? 'No' : 'Sí';
        btn.innerText = btn.innerText==='Banear'?'Desbanear':'Banear';
      }
    } catch(e){ showToast('Error de red','error'); }
  }
}

// =====================
// Eliminar Post
// =====================
function attachDeletePost(btn){
  btn.onclick = async ()=>{
    const row = btn.closest('tr');
    const postId = row.dataset.postid;
    const confirmDelete = await showConfirm('¿Eliminar este post?');
    if(!confirmDelete) return;
    const fd = new FormData();
    fd.append('post_id', postId);
    try{
      const res = await fetch('actions/delete_post.php',{method:'POST',body:fd});
      if(res.status===204){
        showToast('Post eliminado','success');
        row.remove();
      } else {
        showToast('No se pudo eliminar','error');
      }
    } catch(e){ showToast('Error de red','error'); }
  }
}

// =====================
// Cambio de pestañas
// =====================
document.querySelectorAll('.tab-btn').forEach(btn=>{
  btn.onclick = ()=>{
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c=>c.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(btn.dataset.tab).classList.add('active');
  }
});

// =====================
// Inicializar todos los botones
// =====================
document.querySelectorAll('.make-admin-btn').forEach(btn=>attachMakeAdmin(btn));
document.querySelectorAll('.remove-admin-btn').forEach(btn=>attachRemoveAdmin(btn));
document.querySelectorAll('.ban-btn').forEach(btn=>attachBan(btn));
document.querySelectorAll('.delete-post-btn').forEach(btn=>attachDeletePost(btn));
