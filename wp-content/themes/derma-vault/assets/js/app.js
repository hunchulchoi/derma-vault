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
  const setupSuggest = (root) => {
    const input = root.querySelector('input[type="search"]');
    const list = root.querySelector('.search-suggest');
    if (!input || !list || typeof dermaVault === 'undefined') return;
    let timer = 0;
    let items = [];
    let active = -1;
    let seq = 0;
    const type = root.getAttribute('data-suggest-type') || '';
    const close = () => {
      list.hidden = true;
      list.innerHTML = '';
      input.setAttribute('aria-expanded', 'false');
      active = -1;
      items = [];
    };
    const escapeHtml = (value) => String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
    const markQuery = (title, query) => {
      const safe = escapeHtml(title);
      const needle = String(query || '').trim();
      if (needle.length < 2) return safe;
      const pattern = new RegExp('(' + needle.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
      return safe.replace(pattern, '<mark class="search-hit">$1</mark>');
    };
    const render = (suggestions, query) => {
      items = suggestions;
      active = -1;
      if (!suggestions.length) { close(); return; }
      list.innerHTML = suggestions.map((item, index) =>
        '<li role="option" id="' + list.id + '-opt-' + index + '" data-index="' + index + '" data-url="' + item.url.replace(/"/g, '&quot;') + '">'
        + '<span class="suggest-type">' + escapeHtml(item.typeLabel) + '</span>'
        + '<span class="suggest-title"></span></li>'
      ).join('');
      [...list.children].forEach((li, index) => {
        li.querySelector('.suggest-title').innerHTML = markQuery(suggestions[index].title, query);
      });
      list.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    };
    const highlight = (index) => {
      [...list.children].forEach((li, i) => {
        const on = i === index;
        li.setAttribute('aria-selected', String(on));
        li.classList.toggle('is-active', on);
      });
      active = index;
      input.setAttribute('aria-activedescendant', index >= 0 ? list.id + '-opt-' + index : '');
    };
    const go = (url) => {
      if (!url) return;
      window.location.assign(url);
    };
    const fetchSuggest = async (query) => {
      const requestId = ++seq;
      if (!dermaVault.approved) { close(); return; }
      if (query.trim().length < 2) { close(); return; }
      try {
        const params = new URLSearchParams({ q: query.trim() });
        if (type) params.set('type', type);
        const response = await fetch(dermaVault.restUrl + 'search/suggest?' + params.toString(), {
          headers: { 'X-WP-Nonce': dermaVault.nonce }, credentials: 'same-origin', cache: 'no-store'
        });
        if (requestId !== seq) return;
        if (response.status === 401 || response.status === 403) { close(); return; }
        if (!response.ok) throw new Error('suggest failed');
        const data = await response.json();
        if (requestId !== seq) return;
        render(Array.isArray(data.suggestions) ? data.suggestions.filter(item => item && item.url && item.title) : [], query.trim());
      } catch {
        if (requestId === seq) close();
      }
    };
    input.addEventListener('input', () => {
      clearTimeout(timer);
      timer = window.setTimeout(() => fetchSuggest(input.value), 300);
    });
    input.addEventListener('keydown', (event) => {
      if (list.hidden || !items.length) {
        if (event.key === 'Escape') close();
        return;
      }
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        highlight(active < items.length - 1 ? active + 1 : 0);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlight(active > 0 ? active - 1 : items.length - 1);
      } else if (event.key === 'Enter' && active >= 0) {
        event.preventDefault();
        go(items[active].url);
      } else if (event.key === 'Escape') {
        event.preventDefault();
        close();
      }
    });
    list.addEventListener('mousedown', (event) => {
      const option = event.target.closest('[data-url]');
      if (!option) return;
      event.preventDefault();
      go(option.getAttribute('data-url'));
    });
    input.addEventListener('blur', () => { window.setTimeout(close, 120); });
    document.addEventListener('click', (event) => {
      if (!root.contains(event.target)) close();
    });
  };
  document.querySelectorAll('[data-search-suggest]').forEach(setupSuggest);
  document.querySelectorAll('[data-material-id]').forEach(viewer => {
    const button = viewer.querySelector('[data-material-open]');
    const downloadTrigger = viewer.querySelector('[data-material-download-trigger]');
    const status = viewer.querySelector('[data-material-status]');
    const frame = viewer.querySelector('[data-material-frame]');
    const download = viewer.querySelector('[data-material-download]');
    let expiry;
    let currentSignedUrl = null;
    if (!button || !status || !frame) return;
    const openMaterial = async (autoDownload = false) => {
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      if (downloadTrigger) {
        downloadTrigger.disabled = true;
        downloadTrigger.setAttribute('aria-busy', 'true');
      }
      status.textContent = autoDownload
        ? '회원 권한을 확인하고 파일 다운로드를 준비하고 있습니다.'
        : '회원 권한을 확인하고 자료를 불러오고 있습니다.';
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
        currentSignedUrl = url.href;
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
        if (autoDownload && data.downloadAllowed === true) {
          const tempLink = document.createElement('a');
          tempLink.href = url.href;
          tempLink.target = '_blank';
          tempLink.rel = 'noopener noreferrer';
          document.body.appendChild(tempLink);
          tempLink.click();
          tempLink.remove();
          status.textContent = '다운로드가 시작되었습니다. 열람자 정보가 하단에 기록됩니다.';
        }
        if (Number.isFinite(ttl) && ttl > 0) expiry = setTimeout(() => {
          frame.hidden = true; frame.removeAttribute('src');
          currentSignedUrl = null;
          viewer.querySelectorAll('.document-image,.document-watermark').forEach(element => element.remove());
          if (download) { download.hidden = true; download.removeAttribute('href'); }
          status.textContent = '열람 링크가 만료되었습니다. 자료 다시 열기를 눌러 주세요.';
        }, Math.min(ttl, 2147483647));
      } catch (error) {
        status.textContent = error instanceof Error && /[가-힣]/.test(error.message) ? error.message : '자료를 열지 못했습니다. 네트워크 연결을 확인하고 다시 시도해 주세요.';
        button.textContent = '다시 시도';
      } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        if (downloadTrigger) {
          downloadTrigger.disabled = false;
          downloadTrigger.removeAttribute('aria-busy');
        }
      }
    };
    button.addEventListener('click', () => openMaterial(false));
    if (downloadTrigger) {
      downloadTrigger.addEventListener('click', () => {
        if (currentSignedUrl) {
          window.open(currentSignedUrl, '_blank', 'noopener,noreferrer');
        } else {
          openMaterial(true);
        }
      });
    }
    if (viewer.hasAttribute('data-material-autodownload')) {
      openMaterial(true);
    } else if (viewer.hasAttribute('data-material-autostart')) {
      openMaterial(false);
    }
  });

  // Seminar calendar cell interaction
  const setupSeminarCalendar = () => {
    const calendarWrap = document.querySelector('.seminar-calendar-wrap');
    if (!calendarWrap) return;

    const cells = calendarWrap.querySelectorAll('.cal-cell.has-events');
    cells.forEach(cell => {
      cell.addEventListener('click', (e) => {
        if (e.target.closest('a') || e.target.closest('[data-seminar-open]')) return;
        const date = cell.getAttribute('data-date');
        if (!date) return;

        cells.forEach(c => c.classList.remove('is-active-day'));
        cell.classList.add('is-active-day');

        const matchedCards = calendarWrap.querySelectorAll(`.agenda-card[data-event-date="${date}"]`);
        const allCards = calendarWrap.querySelectorAll('.agenda-card');

        if (matchedCards.length > 0) {
          allCards.forEach(c => c.classList.remove('is-selected'));
          matchedCards.forEach(c => c.classList.add('is-selected'));
          matchedCards[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      });
    });
  };
  setupSeminarCalendar();

  // Seminar Left Offcanvas Drawer
  const setupSeminarOffcanvas = () => {
    const offcanvas = document.getElementById('seminar-offcanvas');
    const backdrop = document.getElementById('seminar-offcanvas-backdrop');
    const body = document.getElementById('seminar-offcanvas-body');
    const closeBtn = document.getElementById('seminar-offcanvas-close');
    const extLink = document.getElementById('seminar-offcanvas-external-link');
    const toast = document.getElementById('seminar-toast');

    if (!offcanvas || !backdrop || !body || !closeBtn) return;

    let isOpen = false;
    let currentSeminarId = null;
    let focusedBeforeOpen = null;
    const initialUrl = window.location.href;
    let toastTimer = 0;

    const showToast = (message) => {
      if (!toast) return;
      clearTimeout(toastTimer);
      toast.textContent = message;
      toast.hidden = false;
      toast.classList.remove('is-hiding');
      toastTimer = window.setTimeout(() => {
        toast.classList.add('is-hiding');
        toastTimer = window.setTimeout(() => {
          toast.hidden = true;
          toast.classList.remove('is-hiding');
        }, 250);
      }, 3000);
    };

    const attachRegistrationHandler = (container) => {
      const regForm = container.querySelector('.js-seminar-reg-form');
      if (!regForm) return;

      regForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = regForm.querySelector('button[type="submit"]');
        if (!submitBtn) return;

        const isCurrentlyRegistered = submitBtn.getAttribute('data-registered') === 'true';
        if (isCurrentlyRegistered && !window.confirm('이 세미나의 참석 신청을 취소하시겠습니까?')) {
          return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = '처리 중…';

        try {
          const formData = new FormData(regForm);
          formData.set('ajax', '1');

          const response = await fetch(regForm.action || window.location.href, {
            method: 'POST',
            body: formData,
            headers: {
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
          });

          if (!response.ok) {
            throw new Error('요청 처리에 실패했습니다.');
          }

          const result = await response.json();
          if (!result.success || !result.data) {
            throw new Error(result.data && result.data.message ? result.data.message : '처리 중 오류가 발생했습니다.');
          }

          const data = result.data;
          const isReg = Boolean(data.is_registered);
          const sId = String(data.seminar_id);

          // 1. Update offcanvas button & banner & badge
          submitBtn.setAttribute('data-registered', String(isReg));
          if (isReg) {
            submitBtn.className = 'button js-reg-toggle-btn button-outline button-small btn-cancel-reg';
            submitBtn.innerHTML = '<span>신청 취소</span>';
          } else {
            submitBtn.className = 'button js-reg-toggle-btn button-teal button-small';
            submitBtn.innerHTML = '<svg class="icon icon-check " width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><g fill="currentColor"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" opacity=".5"></path><path d="M16.03 8.97a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.47 4.47-4.47a.75.75 0 0 1 1.06 0Z"></path></g></svg><span>내 세미나로 등록(신청)</span>';
          }

          const banner = container.querySelector('.js-registered-banner');
          if (banner) banner.hidden = !isReg;

          const badge = container.querySelector('.js-registered-badge');
          if (badge) badge.hidden = !isReg;

          if (data.new_nonce) {
            const nonceInput = regForm.querySelector('input[name="_wpnonce"]');
            if (nonceInput) nonceInput.value = data.new_nonce;
          }

          // 2. Reflect on calendar view
          document.querySelectorAll(`.cal-event-pill[data-seminar-open="${sId}"]`).forEach(pill => {
            pill.classList.toggle('is-my-registered', isReg);
            const tag = pill.querySelector('.pill-registered-tag');
            if (isReg && !tag) {
              const newTag = document.createElement('span');
              newTag.className = 'pill-registered-tag';
              newTag.textContent = '✓ 내 신청';
              pill.appendChild(newTag);
            } else if (!isReg && tag) {
              tag.remove();
            }
          });

          // Check parents has-my-registered
          document.querySelectorAll('.cal-cell.has-events').forEach(cell => {
            const hasMy = Boolean(cell.querySelector('.cal-event-pill.is-my-registered'));
            cell.classList.toggle('has-my-registered', hasMy);
            const dot = cell.querySelector('.cell-mobile-dot');
            if (dot) dot.classList.toggle('dot-my-registered', hasMy);
            const mobText = cell.querySelector('.cell-mobile-text');
            if (mobText) {
              mobText.classList.toggle('text-my-registered', hasMy);
              const count = cell.querySelectorAll('.cal-event-pill').length;
              mobText.textContent = count + '건' + (hasMy ? ' · 내 신청' : '');
            }
          });

          // 3. Reflect on agenda card
          const agendaCard = document.getElementById('seminar-' + sId);
          if (agendaCard) {
            agendaCard.classList.toggle('is-my-registered', isReg);
            const badgeRow = agendaCard.querySelector('.agenda-badge-row');
            let myBadge = badgeRow ? badgeRow.querySelector('.badge-my-registered') : null;
            if (isReg && !myBadge && badgeRow) {
              myBadge = document.createElement('span');
              myBadge.className = 'badge badge-my-registered';
              myBadge.innerHTML = '<svg class="icon icon-check " width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><g fill="currentColor"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" opacity=".5"></path><path d="M16.03 8.97a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.47 4.47-4.47a.75.75 0 0 1 1.06 0Z"></path></g></svg> 내가 신청한 세미나';
              badgeRow.prepend(myBadge);
            } else if (!isReg && myBadge) {
              myBadge.remove();
            }

            const actionsWrap = agendaCard.querySelector('.agenda-actions');
            if (actionsWrap) {
              const statusTag = actionsWrap.querySelector('.registered-status-tag');
              if (isReg && !statusTag) {
                const newTag = document.createElement('span');
                newTag.className = 'registered-status-tag';
                newTag.title = '참석 신청이 완료되었습니다';
                newTag.innerHTML = '<svg class="icon icon-check " width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><g fill="currentColor"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" opacity=".5"></path><path d="M16.03 8.97a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.47 4.47-4.47a.75.75 0 0 1 1.06 0Z"></path></g></svg><span>신청 완료</span>';
                actionsWrap.prepend(newTag);
              } else if (!isReg && statusTag) {
                statusTag.remove();
              }
            }
          }

          // 4. Reflect on list view card
          const listCard = document.querySelector(`.content-card[data-seminar-id="${sId}"]`);
          if (listCard) {
            listCard.classList.toggle('is-registered-seminar-card', isReg);
            const calDate = listCard.querySelector('.calendar-date');
            if (calDate) {
              calDate.classList.toggle('is-my-registered', isReg);
              let calTag = calDate.querySelector('.cal-date-my-tag');
              if (isReg && !calTag) {
                calTag = document.createElement('span');
                calTag.className = 'cal-date-my-tag';
                calTag.textContent = '신청';
                calDate.appendChild(calTag);
              } else if (!isReg && calTag) {
                calTag.remove();
              }
            }
            const cardMeta = listCard.querySelector('.card-meta');
            let cardMyBadge = cardMeta ? cardMeta.querySelector('.js-card-my-registered-badge') : null;
            if (isReg && !cardMyBadge && cardMeta) {
              cardMyBadge = document.createElement('span');
              cardMyBadge.className = 'badge badge-my-registered js-card-my-registered-badge';
              cardMyBadge.innerHTML = '<svg class="icon icon-check " width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><g fill="currentColor"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" opacity=".5"></path><path d="M16.03 8.97a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.47 4.47-4.47a.75.75 0 0 1 1.06 0Z"></path></g></svg> 내가 신청한 세미나';
              cardMeta.appendChild(cardMyBadge);
            } else if (!isReg && cardMyBadge) {
              cardMyBadge.remove();
            }
          }

          // 5. Update toolbar my_registered_count
          if (typeof data.registered_count !== 'undefined') {
            let myCountWrap = document.querySelector('.calendar-my-count');
            if (data.registered_count > 0) {
              if (!myCountWrap) {
                const toolbarMeta = document.querySelector('.calendar-toolbar-meta');
                if (toolbarMeta) {
                  myCountWrap = document.createElement('span');
                  myCountWrap.className = 'calendar-my-count';
                  toolbarMeta.prepend(myCountWrap);
                }
              }
              if (myCountWrap) {
                myCountWrap.innerHTML = `내 신청 <strong>${data.registered_count}</strong>건`;
              }
            } else if (myCountWrap) {
              myCountWrap.remove();
            }
          }

          showToast(isReg ? '세미나 참석 신청이 완료되었습니다.' : '참석 신청이 취소되었습니다.');
        } catch (err) {
          alert(err instanceof Error ? err.message : '오류가 발생했습니다.');
        } finally {
          submitBtn.disabled = false;
        }
      });
    };

    const openOffcanvas = async (seminarId, seminarUrl, pushHistory = true) => {
      if (!seminarId) return;

      focusedBeforeOpen = document.activeElement;
      currentSeminarId = seminarId;

      if (extLink) {
        extLink.href = seminarUrl || '#';
      }

      const template = document.getElementById('seminar-template-' + seminarId);
      if (template) {
        body.innerHTML = '';
        const clone = template.content.cloneNode(true);
        body.appendChild(clone);
        attachRegistrationHandler(body);
      } else if (seminarUrl) {
        body.innerHTML = '<div class="seminar-offcanvas-loading"><div class="loading-spinner"></div><p>세미나 상세 정보를 불러오는 중입니다…</p></div>';
        try {
          const res = await fetch(seminarUrl, { credentials: 'same-origin' });
          if (!res.ok) throw new Error('상세를 불러오지 못했습니다.');
          const html = await res.text();
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          const inner = doc.querySelector('.seminar-detail-inner');
          if (inner) {
            body.innerHTML = '';
            body.appendChild(inner);
            attachRegistrationHandler(body);
          } else {
            throw new Error('내용을 찾을 수 없습니다.');
          }
        } catch (err) {
          body.innerHTML = `<div class="seminar-offcanvas-placeholder"><p class="muted">${err instanceof Error ? err.message : '오류가 발생했습니다.'}</p><a class="button button-outline button-small" href="${seminarUrl}">전체 페이지로 열기</a></div>`;
        }
      }

      offcanvas.classList.add('is-open');
      backdrop.classList.add('is-open');
      offcanvas.setAttribute('aria-hidden', 'false');
      document.body.classList.add('has-seminar-offcanvas-open');
      isOpen = true;

      closeBtn.focus();

      if (pushHistory && seminarUrl) {
        try {
          history.pushState({ seminarOffcanvasId: seminarId, seminarUrl: seminarUrl }, '', seminarUrl);
        } catch (_) {}
      }
    };

    const closeOffcanvas = (pushHistory = true) => {
      if (!isOpen) return;

      offcanvas.classList.remove('is-open');
      backdrop.classList.remove('is-open');
      offcanvas.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('has-seminar-offcanvas-open');
      isOpen = false;
      currentSeminarId = null;

      if (focusedBeforeOpen && typeof focusedBeforeOpen.focus === 'function') {
        focusedBeforeOpen.focus();
      }

      if (pushHistory) {
        try {
          history.pushState({}, '', initialUrl);
        } catch (_) {}
      }
    };

    // Trigger click delegator
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-seminar-open]');
      if (!trigger) return;

      // Ignore middle click or modifier keys to allow standard new-tab behavior
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
        return;
      }

      e.preventDefault();
      const sId = trigger.getAttribute('data-seminar-open');
      const sUrl = trigger.getAttribute('data-seminar-url') || trigger.getAttribute('href');
      openOffcanvas(sId, sUrl, true);
    });

    closeBtn.addEventListener('click', () => closeOffcanvas(true));
    backdrop.addEventListener('click', () => closeOffcanvas(true));

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen) {
        e.preventDefault();
        closeOffcanvas(true);
      }
    });

    window.addEventListener('popstate', (e) => {
      if (e.state && e.state.seminarOffcanvasId) {
        openOffcanvas(e.state.seminarOffcanvasId, e.state.seminarUrl, false);
      } else if (isOpen) {
        closeOffcanvas(false);
      }
    });

    // Check query param e.g. ?open=<id>
    const urlParams = new URLSearchParams(window.location.search);
    const autoOpenId = urlParams.get('open');
    if (autoOpenId) {
      const template = document.getElementById('seminar-template-' + autoOpenId);
      if (template) {
        openOffcanvas(autoOpenId, template.getAttribute('data-seminar-url'), false);
      }
    }
  };
  setupSeminarOffcanvas();
})();
