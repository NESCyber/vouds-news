document.addEventListener('DOMContentLoaded', () => {
  const header = document.querySelector('.site-header');

  if (header) {
    const onScroll = () => {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  const navInner = document.querySelector('.main-nav-inner');
  const activeLink = document.querySelector('.main-nav-inner .nav-link.is-active');

  if (navInner && activeLink) {
    activeLink.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
  }

  const adminToggle = document.querySelector('.admin-menu-toggle');
  const adminSide = document.getElementById('admin-side');

  if (adminToggle && adminSide) {
    const setAdminOpen = (open) => {
      adminSide.classList.toggle('open', open);
      adminToggle.setAttribute('aria-expanded', String(open));
    };

    adminToggle.addEventListener('click', () => {
      setAdminOpen(!adminSide.classList.contains('open'));
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth >= 900) {
        setAdminOpen(false);
      }
    });
  }

  const popup = document.querySelector('[data-popup]');
  if (popup) {
    const popupId = popup.getAttribute('data-popup-id') || 'default';
    const storageKey = `vouds_popup_dismissed_${popupId}`;
    const closePopup = () => {
      popup.setAttribute('hidden', 'hidden');
      try {
        sessionStorage.setItem(storageKey, '1');
      } catch (_error) {
        // ignore storage errors
      }
    };
    const openPopup = () => popup.removeAttribute('hidden');

    let dismissed = false;
    try {
      dismissed = sessionStorage.getItem(storageKey) === '1';
    } catch (_error) {
      dismissed = false;
    }

    if (!dismissed) {
      setTimeout(openPopup, 700);
    }

    popup.querySelectorAll('[data-popup-close]').forEach((el) => {
      el.addEventListener('click', closePopup);
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        closePopup();
      }
    });
  }

  const searchPageInput = document.querySelector('.search-form--page .search-input');
  if (searchPageInput instanceof HTMLInputElement) {
    searchPageInput.focus();
  }
});

// file input preview helpers
document.addEventListener('change', (e) => {
  const el = e.target;
  if (!(el instanceof HTMLInputElement) || el.type !== 'file') return;

  const container = el.closest('.form-grid') || el.parentElement;
  if (!container) return;

  // find or create preview node
  let preview = container.querySelector('.js-file-preview');
  if (!preview) {
    preview = document.createElement('div');
    preview.className = 'js-file-preview thumb-preview';
    el.parentNode.insertBefore(preview, el.nextSibling);
  }

  const file = el.files && el.files[0];
  if (!file) {
    preview.innerHTML = '';
    return;
  }

  if (!file.type.startsWith('image/')) {
    preview.innerHTML = '<div class="muted">Selected file is not an image</div>';
    return;
  }

  const reader = new FileReader();
  reader.onload = () => {
    preview.innerHTML = '';
    const img = document.createElement('img');
    img.src = String(reader.result);
    img.alt = file.name;
    preview.appendChild(img);
  };
  reader.readAsDataURL(file);
});
