(() => {
  'use strict';
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('#site-nav');
  if (toggle && nav) {
    const close = () => { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); };
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      nav.classList.toggle('is-open', open);
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') { close(); toggle.focus(); }
    });
    document.addEventListener('click', event => { if (!nav.contains(event.target) && !toggle.contains(event.target)) close(); });
    window.matchMedia('(min-width: 901px)').addEventListener('change', close);
  }
  document.querySelectorAll('.password-toggle').forEach(button => {
    button.addEventListener('click', () => {
      const field = document.getElementById(button.getAttribute('aria-controls'));
      if (!field) return;
      const show = field.type === 'password';
      field.type = show ? 'text' : 'password';
      button.textContent = show ? '숨김' : '표시';
      button.setAttribute('aria-pressed', String(show));
    });
  });
  document.querySelectorAll('.member-form').forEach(form => {
    form.addEventListener('submit', () => {
      const button = form.querySelector('button[type="submit"]');
      if (button && form.checkValidity()) { button.disabled = true; button.setAttribute('aria-busy', 'true'); button.textContent = '처리 중…'; }
    });
  });
  window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
  document.querySelectorAll('[data-material-id]').forEach(viewer => {
    const button = viewer.querySelector('[data-material-open]');
    const status = viewer.querySelector('[data-material-status]');
    const frame = viewer.querySelector('[data-material-frame]');
    const download = viewer.querySelector('[data-material-download]');
    let expiry;
    if (!button || !status || !frame) return;
    button.addEventListener('click', async () => {
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      status.textContent = '회원 권한을 확인하고 자료를 불러오고 있습니다.';
      frame.hidden = true;
      frame.removeAttribute('src');
      if (download) { download.hidden = true; download.removeAttribute('href'); }
      viewer.querySelectorAll('.document-image,.material-watermark,.document-watermark').forEach(element => element.remove());
      clearTimeout(expiry);
      try {
        const response = await fetch(dermaVault.restUrl + 'materials/' + encodeURIComponent(viewer.dataset.materialId) + '/view', {
          headers: { 'X-WP-Nonce': dermaVault.nonce }, credentials: 'same-origin', cache: 'no-store'
        });
        if (!response.ok) throw new Error(response.status === 401 || response.status === 403 ? '로그인 또는 승인 상태를 확인한 뒤 다시 열어 주세요.' : '자료를 불러오지 못했습니다. 잠시 후 다시 시도해 주세요.');
        const data = await response.json();
        const url = new URL(data.url);
        if (!['https:', 'http:'].includes(url.protocol) || (window.location.protocol === 'https:' && url.protocol !== 'https:')) throw new Error('자료 연결을 확인할 수 없습니다. 담당자에게 문의해 주세요.');
        const mime = String(data.mimeType || '').toLowerCase();
        if (!['application/pdf', 'image/jpeg', 'image/png', 'image/webp'].includes(mime)) throw new Error('이 파일 형식은 웹에서 열 수 없습니다. 담당자에게 문의해 주세요.');
        const ttl = Number(data.expiresAt) * 1000 - Date.now();
        if (!Number.isFinite(ttl) || ttl <= 0) throw new Error('열람 링크가 만료되었습니다. 다시 시도해 주세요.');
        const watermark = data.watermark || {};
        const label = [watermark.name, watermark.hospital, watermark.viewedAt].filter(value => typeof value === 'string').join(' · ');
        if (!label) throw new Error('열람자 정보를 확인할 수 없습니다. 다시 로그인해 주세요.');
        const identity = document.createElement('p');
        identity.className = 'material-watermark';
        identity.textContent = '열람 기록: ' + label;
        viewer.appendChild(identity);
        let wrap = viewer.querySelector('.document-wrap');
        if (!wrap) { wrap = document.createElement('div'); wrap.className = 'document-wrap'; frame.before(wrap); wrap.appendChild(frame); }
        const overlay = document.createElement('div');
        overlay.className = 'document-watermark';
        overlay.textContent = label;
        wrap.appendChild(overlay);
        if (mime === 'application/pdf') { frame.src = url.href + (data.downloadAllowed === true ? '' : '#toolbar=0&navpanes=0'); frame.hidden = false; }
        else { const image = document.createElement('img'); image.className = 'document-image'; image.alt = '회원 전용 자료'; image.src = url.href; wrap.appendChild(image); }
        if (download && data.downloadAllowed === true) { download.href = url.href; download.hidden = false; }
        status.textContent = '열람자 정보가 표시됩니다. 화면 촬영이나 파일 복제를 완전히 막을 수는 없습니다.';
        button.textContent = '자료 다시 열기';
        if (Number.isFinite(ttl) && ttl > 0) expiry = setTimeout(() => {
          frame.hidden = true; frame.removeAttribute('src');
          viewer.querySelectorAll('.document-image,.document-watermark').forEach(element => element.remove());
          if (download) { download.hidden = true; download.removeAttribute('href'); }
          status.textContent = '열람 링크가 만료되었습니다. 자료 다시 열기를 눌러 주세요.';
        }, Math.min(ttl, 2147483647));
      } catch (error) {
        status.textContent = error instanceof Error && /[가-힣]/.test(error.message) ? error.message : '자료를 열지 못했습니다. 네트워크 연결을 확인하고 다시 시도해 주세요.';
        button.textContent = '다시 시도';
      } finally { button.disabled = false; button.removeAttribute('aria-busy'); }
    });
  });
})();
