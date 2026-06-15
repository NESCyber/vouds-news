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

  // --- THEME TOGGLE CONTROLLER ---
  const themeToggles = document.querySelectorAll('#theme-toggle');
  const getTheme = () => document.documentElement.getAttribute('data-theme') || 'light';
  
  const applyTheme = (theme) => {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('vouds-theme', theme);
  };

  themeToggles.forEach(toggle => {
    toggle.addEventListener('click', () => {
      const nextTheme = getTheme() === 'light' ? 'dark' : 'light';
      applyTheme(nextTheme);
    });
  });

  // --- NEWSLETTER SUBSCRIPTION AJAX ---
  const newsletterForm = document.getElementById('newsletter-subscribe-form');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const statusEl = document.getElementById('newsletter-status');
      const emailInput = newsletterForm.querySelector('input[name="email"]');
      const submitBtn = newsletterForm.querySelector('button[type="submit"]');
      
      if (!emailInput || !statusEl || !submitBtn) return;
      
      const email = emailInput.value.trim();
      if (email === '') return;
      
      statusEl.className = 'ajax-status';
      statusEl.textContent = 'Subscribing...';
      statusEl.style.display = 'block';
      submitBtn.disabled = true;

      const formData = new FormData();
      formData.append('email', email);

      // Resolve base API URL relative to root
      fetch('api.php?action=subscribe', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          statusEl.className = 'ajax-status ajax-status--success';
          statusEl.textContent = data.message;
          emailInput.value = '';
        } else {
          statusEl.className = 'ajax-status ajax-status--error';
          statusEl.textContent = data.error || 'An error occurred.';
        }
      })
      .catch(() => {
        statusEl.className = 'ajax-status ajax-status--error';
        statusEl.textContent = 'Network error. Please try again.';
      })
      .finally(() => {
        submitBtn.disabled = false;
      });
    });
  }

  // --- COMMENTS SUBMISSION AJAX ---
  const commentForm = document.getElementById('comment-submission-form');
  if (commentForm) {
    commentForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const statusEl = document.getElementById('comment-status');
      const submitBtn = commentForm.querySelector('button[type="submit"]');
      
      if (!statusEl || !submitBtn) return;
      
      statusEl.className = 'ajax-status';
      statusEl.textContent = 'Submitting comment...';
      statusEl.style.display = 'block';
      submitBtn.disabled = true;

      const formData = new FormData(commentForm);

      fetch('api.php?action=comment', {
        method: 'POST',
        body: formData
      })
      .then(res => {
        if (res.status === 419) {
          throw new Error('Security token expired. Please refresh the page.');
        }
        return res.json();
      })
      .then(data => {
        if (data.success) {
          statusEl.className = 'ajax-status ajax-status--success';
          statusEl.textContent = data.message;
          commentForm.reset();
        } else {
          statusEl.className = 'ajax-status ajax-status--error';
          statusEl.textContent = data.error || 'An error occurred.';
        }
      })
      .catch(err => {
        statusEl.className = 'ajax-status ajax-status--error';
        statusEl.textContent = err.message || 'Network error. Please try again.';
      })
      .finally(() => {
        submitBtn.disabled = false;
      });
    });
  }

  // --- NESTED COMMENTS REPLY TOGGLES ---
  document.addEventListener('click', (e) => {
    const target = e.target;
    if (!(target instanceof HTMLButtonElement)) return;

    if (target.classList.contains('btn-reply-toggle')) {
      const parentId = target.getAttribute('data-reply-to');
      const container = document.getElementById(`reply-form-${parentId}`);
      if (container) {
        if (container.style.display === 'none') {
          container.style.display = 'block';
          const nameInput = container.querySelector('input[name="name"]');
          if (nameInput) nameInput.focus();
        } else {
          container.style.display = 'none';
        }
      }
    }

    if (target.classList.contains('btn-reply-cancel')) {
      const parentId = target.getAttribute('data-reply-to');
      const container = document.getElementById(`reply-form-${parentId}`);
      if (container) {
        container.style.display = 'none';
      }
    }
  });

  // --- NESTED COMMENTS SUBMISSION AJAX ---
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('comment-submission-form-nested')) return;

    e.preventDefault();
    const statusEl = form.querySelector('.nested-comment-status');
    const submitBtn = form.querySelector('button[type="submit"]');

    if (!statusEl || !submitBtn) return;

    statusEl.className = 'ajax-status';
    statusEl.textContent = 'Submitting reply...';
    statusEl.style.display = 'block';
    submitBtn.disabled = true;

    const formData = new FormData(form);

    fetch('api.php?action=comment', {
      method: 'POST',
      body: formData
    })
    .then(res => {
      if (res.status === 419) {
        throw new Error('Security token expired. Please refresh the page.');
      }
      return res.json();
    })
    .then(data => {
      if (data.success) {
        statusEl.className = 'ajax-status ajax-status--success';
        statusEl.textContent = data.message;
        form.reset();
        setTimeout(() => {
          const container = form.closest('.reply-form-container');
          if (container) container.style.display = 'none';
        }, 3000);
      } else {
        statusEl.className = 'ajax-status ajax-status--error';
        statusEl.textContent = data.error || 'An error occurred.';
      }
    })
    .catch(err => {
      statusEl.className = 'ajax-status ajax-status--error';
      statusEl.textContent = err.message || 'Network error. Please try again.';
    })
    .finally(() => {
      submitBtn.disabled = false;
    });
  });

  // --- POLL VOTING AJAX ---
  const pollForm = document.getElementById('poll-voting-form');
  if (pollForm) {
    pollForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const statusEl = document.getElementById('poll-status');
      const submitBtn = pollForm.querySelector('button[type="submit"]');
      const selectedOption = pollForm.querySelector('input[name="option_id"]:checked');
      
      if (!selectedOption || !statusEl || !submitBtn) return;
      
      statusEl.className = 'ajax-status';
      statusEl.textContent = 'Submitting vote...';
      statusEl.style.display = 'block';
      submitBtn.disabled = true;

      const formData = new FormData();
      formData.append('option_id', selectedOption.value);
      formData.append('poll_id', pollForm.querySelector('input[name="poll_id"]').value);

      fetch('api.php?action=poll_vote', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          statusEl.style.display = 'none';
          
          const pollWrapper = document.getElementById('poll-widget-container');
          if (pollWrapper && data.options) {
            let totalVotes = data.options.reduce((sum, opt) => sum + parseInt(opt.votes), 0);
            
            let html = '<div class="poll-widget"><div class="poll-results-list">';
            data.options.forEach(opt => {
              let pct = totalVotes > 0 ? Math.round((parseInt(opt.votes) / totalVotes) * 100) : 0;
              html += `
                <div class="poll-result-bar-wrapper">
                  <div class="poll-result-info">
                    <span class="poll-result-label">${escapeHtml(opt.option_text)}</span>
                    <span class="poll-result-percent">${pct}%</span>
                  </div>
                  <div class="poll-result-bar-outer">
                    <div class="poll-result-bar-inner" style="width: ${pct}%"></div>
                  </div>
                </div>
              `;
            });
            html += `</div><p class="muted" style="font-size:0.85rem;margin-top:0.5rem;text-align:center;">Total votes: ${totalVotes}</p></div>`;
            pollWrapper.innerHTML = html;
          }
        } else {
          statusEl.className = 'ajax-status ajax-status--error';
          statusEl.textContent = data.error || 'An error occurred.';
          submitBtn.disabled = false;
        }
      })
      .catch(() => {
        statusEl.className = 'ajax-status ajax-status--error';
        statusEl.textContent = 'Network error. Please try again.';
        submitBtn.disabled = false;
      });
    });
  }

  // --- MOBILE HEADER SEARCH TOGGLE ---
  const searchLink = document.querySelector('.nav-search-link');
  const navSearchForm = document.querySelector('.nav-search-form');
  if (searchLink && navSearchForm) {
    searchLink.addEventListener('click', (e) => {
      if (window.innerWidth < 900) {
        e.preventDefault();
        navSearchForm.classList.toggle('is-open');
        if (navSearchForm.classList.contains('is-open')) {
          const input = navSearchForm.querySelector('.search-input');
          if (input) input.focus();
        }
      }
    });
  }

  // --- AJAX LIVE SEARCH CONTROLLER ---
  const searchInputs = document.querySelectorAll('.search-input');
  searchInputs.forEach(input => {
    let debounceTimeout = null;
    const searchField = input.closest('.search-field');
    if (!searchField) return;

    const dropdown = document.createElement('div');
    dropdown.className = 'search-results-dropdown';
    dropdown.style.display = 'none';
    searchField.appendChild(dropdown);

    input.addEventListener('input', () => {
      clearTimeout(debounceTimeout);
      const query = input.value.trim();

      if (query === '') {
        dropdown.style.display = 'none';
        dropdown.innerHTML = '';
        return;
      }

      debounceTimeout = setTimeout(() => {
        const formData = new FormData();
        formData.append('q', query);

        fetch('api.php?action=live_search', {
          method: 'POST',
          body: formData
        })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            renderSearchResults(dropdown, data.results, query);
          }
        })
        .catch(err => {
          console.error('Live search error:', err);
        });
      }, 250);
    });

    document.addEventListener('click', (e) => {
      if (!searchField.contains(e.target)) {
        dropdown.style.display = 'none';
      }
    });

    input.addEventListener('focus', () => {
      if (input.value.trim() !== '' && dropdown.children.length > 0) {
        dropdown.style.display = 'block';
      }
    });
  });

  function renderSearchResults(dropdown, results, query) {
    dropdown.innerHTML = '';
    if (results.length === 0) {
      dropdown.innerHTML = `<div class="search-result-no-results">No results found for "${escapeHtml(query)}"</div>`;
      dropdown.style.display = 'block';
      return;
    }

    results.forEach(post => {
      const item = document.createElement('a');
      item.className = 'search-result-item';
      item.href = `index.php?page=post&slug=${encodeURIComponent(post.slug)}`;

      const thumbHtml = post.image_url 
        ? `<img class="search-result-thumb" src="${escapeHtml(post.image_url)}" alt="${escapeHtml(post.title)}">`
        : `<div class="search-result-thumb--placeholder"></div>`;

      item.innerHTML = `
        ${thumbHtml}
        <div class="search-result-info">
          <span class="search-result-category">${escapeHtml(post.category_name || 'General')}</span>
          <span class="search-result-title">${escapeHtml(post.title)}</span>
        </div>
      `;
      dropdown.appendChild(item);
    });

    dropdown.style.display = 'block';
  }

  function escapeHtml(string) {
    return String(string).replace(/[&<>"']/g, function (s) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[s];
    });
  }
  // --- SCROLL PROGRESS BAR ---
  const progressBar = document.getElementById('scroll-progress');
  if (progressBar) {
    const updateScrollProgress = () => {
      const scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
      if (scrollHeight > 0) {
        const scrolled = (window.scrollY / scrollHeight) * 100;
        progressBar.style.width = scrolled + '%';
      } else {
        progressBar.style.width = '0%';
      }
    };
    window.addEventListener('scroll', updateScrollProgress, { passive: true });
    window.addEventListener('resize', updateScrollProgress, { passive: true });
    updateScrollProgress();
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
