(function () {
	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function parseList(raw) {
		try {
			var data = JSON.parse(raw || '[]');
			return Array.isArray(data) ? data : [];
		} catch (e) {
			return [];
		}
	}

	ready(function () {
		var modal = document.getElementById('portfolioModal');
		if (!modal) {
			return;
		}

		var titleEl = modal.querySelector('[data-portfolio-title]');
		var cityEl = modal.querySelector('[data-portfolio-city]');
		var cityRow = modal.querySelector('[data-portfolio-city-row]');
		var gallery = modal.querySelector('[data-portfolio-gallery]');
		var hero = modal.querySelector('[data-portfolio-hero]');
		var video = modal.querySelector('[data-portfolio-video]');
		var playBtn = modal.querySelector('[data-portfolio-play]');
		var player = modal.querySelector('[data-portfolio-player]');
		var seek = modal.querySelector('[data-portfolio-seek]');
		var volume = modal.querySelector('[data-portfolio-volume]');
		var thumbs = modal.querySelector('[data-portfolio-thumbs]');
		var closeBtn = modal.querySelector('[data-portfolio-close]');
		var lastFocus = null;
		var scrubbing = false;
		var heroImages = [];
		var canZoom = !!(window.jQuery && jQuery.fancybox);
		var expandBtn = null;

		if (canZoom && hero) {
			expandBtn = document.createElement('button');
			expandBtn.type = 'button';
			expandBtn.className = 'portfolio-modal__expand';
			expandBtn.setAttribute('aria-label', 'Открыть фото на весь экран');
			expandBtn.hidden = true;
			expandBtn.innerHTML = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3 8V3h5M17 8V3h-5M3 12v5h5M17 12v5h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			hero.parentNode.appendChild(expandBtn);
		}

		function openFullscreen() {
			if (!canZoom || hero.hidden || !heroImages.length) {
				return;
			}
			jQuery.fancybox.open(
				heroImages.map(function (src) {
					return { src: src, type: 'image' };
				}),
				{
					baseClass: 'portfolio-fullscreen',
					buttons: ['zoom', 'close'],
					hash: false,
					lang: 'ru',
					i18n: {
						ru: {
							CLOSE: 'Закрыть',
							NEXT: 'Следующее фото',
							PREV: 'Предыдущее фото',
							ZOOM: 'Увеличить',
							ERROR: 'Не удалось загрузить фото'
						}
					}
				},
				Math.max(0, heroImages.indexOf(hero.getAttribute('src')))
			);
		}

		function fullscreenOpen() {
			return !!document.querySelector('.portfolio-fullscreen');
		}

		function setPlaying(on) {
			if (!playBtn) {
				return;
			}
			playBtn.classList.toggle('is-playing', on);
			playBtn.setAttribute('aria-label', on ? 'Пауза' : 'Смотреть видео');
		}

		function stopVideo() {
			if (!video) {
				return;
			}
			video.pause();
			try {
				video.currentTime = 0;
			} catch (e) {}
			if (seek) {
				seek.value = '0';
			}
			setPlaying(false);
		}

		function showMedia(item, button) {
			stopVideo();
			var nodes = thumbs.querySelectorAll('.portfolio-modal__thumb');
			for (var i = 0; i < nodes.length; i++) {
				nodes[i].classList.toggle('is-active', nodes[i] === button);
			}
			if (item.type === 'video' && video && playBtn && player) {
				hero.hidden = true;
				video.hidden = false;
				video.src = item.src;
				playBtn.hidden = false;
				player.hidden = false;
				if (expandBtn) {
					expandBtn.hidden = true;
				}
			} else {
				if (video.getAttribute('src')) {
					video.removeAttribute('src');
					video.load();
				}
				video.hidden = true;
				playBtn.hidden = true;
				player.hidden = true;
				hero.hidden = false;
				hero.src = item.src;
				if (expandBtn) {
					expandBtn.hidden = false;
				}
			}
		}

		function openFrom(card) {
			var media = [];
			heroImages = [];
			parseList(card.getAttribute('data-images')).forEach(function (src) {
				if (src) {
					media.push({ type: 'image', src: src });
					heroImages.push(src);
				}
			});
			parseList(card.getAttribute('data-videos')).forEach(function (src) {
				if (src) {
					media.push({ type: 'video', src: src });
				}
			});

			var name = card.getAttribute('data-title') || '';
			var city = card.getAttribute('data-city') || '';
			titleEl.textContent = name;
			hero.alt = name;

			if (city) {
				cityEl.textContent = city;
				cityRow.hidden = false;
			} else {
				cityEl.textContent = '';
				cityRow.hidden = true;
			}

			thumbs.innerHTML = '';
			if (media.length) {
				gallery.hidden = false;
				media.forEach(function (item, index) {
					var button = document.createElement('button');
					button.type = 'button';
					button.className = 'portfolio-modal__thumb' + (item.type === 'video' ? ' portfolio-modal__thumb--video' : '');
					button.setAttribute('aria-label', (item.type === 'video' ? 'Видео ' : 'Фото ') + (index + 1));
					if (item.type === 'video') {
						var preview = document.createElement('video');
						preview.muted = true;
						preview.playsInline = true;
						preview.preload = 'metadata';
						preview.src = item.src + '#t=0.1';
						button.appendChild(preview);
						var badge = document.createElement('span');
						badge.className = 'portfolio-modal__thumb-play';
						badge.setAttribute('aria-hidden', 'true');
						button.appendChild(badge);
					} else {
						var img = document.createElement('img');
						img.src = item.src;
						img.alt = '';
						button.appendChild(img);
					}
					button.addEventListener('click', function () {
						if (button.classList.contains('is-active')) {
							return;
						}
						showMedia(item, button);
					});
					thumbs.appendChild(button);
				});
				showMedia(media[0], thumbs.querySelector('.portfolio-modal__thumb'));
			} else {
				gallery.hidden = true;
				stopVideo();
				hero.removeAttribute('src');
			}

			lastFocus = document.activeElement;
			modal.hidden = false;
			document.body.classList.add('portfolio-modal-open');
			if (closeBtn) {
				closeBtn.focus();
			}
		}

		function closeModal() {
			if (modal.hidden) {
				return;
			}
			stopVideo();
			if (video && video.getAttribute('src')) {
				video.removeAttribute('src');
				video.load();
			}
			modal.hidden = true;
			document.body.classList.remove('portfolio-modal-open');
			if (lastFocus && typeof lastFocus.focus === 'function') {
				lastFocus.focus();
			}
		}

		if (playBtn && video) {
			playBtn.addEventListener('click', function () {
				if (video.hidden || !video.getAttribute('src')) {
					return;
				}
				if (video.paused) {
					var pending = video.play();
					if (pending && typeof pending.catch === 'function') {
						pending.catch(function () {});
					}
				} else {
					video.pause();
				}
			});
			video.addEventListener('play', function () {
				setPlaying(true);
			});
			video.addEventListener('pause', function () {
				setPlaying(false);
			});
			video.addEventListener('ended', function () {
				setPlaying(false);
			});
			video.addEventListener('timeupdate', function () {
				if (scrubbing || !seek || !video.duration || !isFinite(video.duration)) {
					return;
				}
				seek.value = String(Math.round((video.currentTime / video.duration) * 1000));
			});
		}

		if (seek && video) {
			seek.addEventListener('pointerdown', function () {
				scrubbing = true;
			});
			seek.addEventListener('pointerup', function () {
				scrubbing = false;
			});
			seek.addEventListener('change', function () {
				scrubbing = false;
			});
			seek.addEventListener('input', function () {
				if (!video.duration || !isFinite(video.duration)) {
					return;
				}
				video.currentTime = (Number(seek.value) / 1000) * video.duration;
			});
		}

		if (volume && video) {
			volume.addEventListener('input', function () {
				video.volume = Number(volume.value);
			});
		}

		document.addEventListener('click', function (event) {
			var opener = event.target.closest('.js-portfolio-open');
			if (opener) {
				var card = opener.closest('.portfolio-card');
				if (card) {
					event.preventDefault();
					openFrom(card);
				}
				return;
			}
			if (event.target.closest('[data-portfolio-close]')) {
				event.preventDefault();
				closeModal();
			}
		});

		modal.addEventListener('click', function (event) {
			if (event.target === modal) {
				closeModal();
			}
		});

		if (canZoom && hero) {
			hero.addEventListener('click', openFullscreen);
			expandBtn.addEventListener('click', openFullscreen);
		}

		document.addEventListener('keydown', function (event) {
			// Esc в полноэкранном фото закрывает только его, окно работы остаётся
			if (event.key === 'Escape' && !fullscreenOpen()) {
				closeModal();
			}
		});

		var contact = modal.querySelector('[data-portfolio-contact]');
		if (contact) {
			contact.addEventListener('click', function (event) {
				event.preventDefault();
				closeModal();
				if (window.jQuery && jQuery.fancybox) {
					jQuery.fancybox.open({
						src: '#callback',
						type: 'inline'
					});
				}
			});
		}
	});
})();
