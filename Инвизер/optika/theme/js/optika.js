/* Раздел «Оптика»: фильтр, галерея, цвет, вкладки, вопросы, пара «оправа + линзы», заявка. Без библиотек. */
(function () {
	var $ = function (s, r) {
		return (r || document).querySelector(s);
	};
	var $$ = function (s, r) {
		return Array.prototype.slice.call((r || document).querySelectorAll(s));
	};
	var press = function (list, on) {
		list.forEach(function (b) {
			b.setAttribute('aria-pressed', String(b === on));
		});
	};
	/* В Метрику уходит только имя события, без данных посетителя */
	var goal = function (name) {
		if (typeof window.ym === 'function') window.ym(99836387, 'reachGoal', name);
	};

	/* Фильтр. Состояние хранится в адресе после #, новых страниц для поиска не создаёт.
	   Пример: /optika/opravy/#gender=women,men&size=m&price-max=8000 */
	var filter = $('.opt-filter');
	if (filter) {
		var cards = $$('.opt-results .opt-card'),
			checks = $$('input[type="checkbox"]', filter);
		var pmin = filter.elements['price-min'],
			pmax = filter.elements['price-max'];
		var opener = $('.opt-filter-open'),
			applied = $('.opt-applied'),
			ageGroup = $('[data-group="age"]', filter);
		var keys = ['gender', 'age', 'size', 'type', 'material', 'color', 'brand'];
		var small = window.matchMedia('(max-width: 992px)');
		var word = function (n) {
			var a = n % 10,
				b = n % 100;
			return n + ' ' + (a === 1 && b !== 11 ? 'оправа' : a > 1 && a < 5 && (b < 12 || b > 14) ? 'оправы' : 'оправ');
		};
		var vals = function (c, k) {
			return (c.dataset[k] || '').split(' ');
		};
		var picked = function () {
			var s = {};
			keys.forEach(function (k) {
				s[k] = checks
					.filter(function (i) {
						return i.name === k && i.checked;
					})
					.map(function (i) {
						return i.value;
					});
			});
			return s;
		};
		/* skip — группа, которую не учитываем: нужно для подсчёта товаров у каждого значения */
		var match = function (c, s, skip) {
			var p = +c.dataset.price;
			if ((pmin.value && p < +pmin.value) || (pmax.value && p > +pmax.value)) return false;
			return keys.every(function (k) {
				/* Возраст отбирает только детские оправы */
				if (k === skip || !s[k].length || (k === 'age' && c.dataset.gender !== 'kids')) return true;
				return s[k].some(function (v) {
					return vals(c, k).indexOf(v) > -1;
				});
			});
		};
		var chip = function (text, off) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'opt-chip';
			b.textContent = text;
			b.setAttribute('aria-label', 'Убрать: ' + text);
			b.addEventListener('click', function () {
				off();
				apply(true);
			});
			applied.appendChild(b);
		};
		/* Если выбран цвет, показываем оправу в этом цвете */
		var paint = function (c, colors) {
			var dots = $$('.opt-dots i', c),
				img = $('.opt-card__image img', c),
				buy = $('[data-order]', c);
			var dot =
				dots.filter(function (d) {
					return colors.indexOf(d.dataset.color) > -1;
				})[0] || dots[0];
			if (!dot) return;
			buy.dataset.color = dot.title;
			if (img && dot.dataset.image && img.getAttribute('src') !== dot.dataset.image) {
				img.src = dot.dataset.image;
				img.alt = 'Оправа ' + buy.dataset.name + ', ' + dot.title;
			}
		};
		var apply = function (save) {
			var kids = checks.some(function (i) {
				return i.name === 'gender' && i.value === 'kids' && i.checked;
			});
			if (ageGroup) ageGroup.hidden = !kids;
			if (!kids)
				checks.forEach(function (i) {
					if (i.name === 'age') i.checked = false;
				});
			var s = picked(),
				n = 0,
				used = 0;
			cards.forEach(function (c) {
				var ok = match(c, s);
				c.hidden = !ok;
				if (ok) n++;
				paint(c, s.color);
			});
			applied.textContent = '';
			checks.forEach(function (i) {
				var m = cards.filter(function (c) {
					return match(c, s, i.name) && vals(c, i.name).indexOf(i.value) > -1;
				}).length;
				$('small', i.parentNode).textContent = m;
				i.disabled = !m && !i.checked;
				if (i.checked) {
					used++;
					chip($('span', i.parentNode).textContent, function () {
						i.checked = false;
					});
				}
			});
			if (pmin.value) {
				used++;
				chip('от ' + pmin.value + ' ₽', function () {
					pmin.value = '';
				});
			}
			if (pmax.value) {
				used++;
				chip('до ' + pmax.value + ' ₽', function () {
					pmax.value = '';
				});
			}
			$('.opt-count').textContent = word(n);
			$('.opt-filter-show', filter).textContent = n ? 'Показать ' + word(n) : 'Ничего не найдено';
			$('span', opener).textContent = used || '';
			$('.opt-bar .opt-reset').hidden = !used;
			$('.opt-empty').hidden = n > 0;
			if (save) {
				var h = keys
					.filter(function (k) {
						return s[k].length;
					})
					.map(function (k) {
						return k + '=' + s[k].join(',');
					});
				[pmin, pmax].forEach(function (f) {
					if (f.value) h.push(f.name + '=' + f.value);
				});
				history.replaceState(null, '', h.length ? '#' + h.join('&') : location.pathname + location.search);
			}
		};
		var read = function () {
			var p = new URLSearchParams(location.hash.slice(1));
			checks.forEach(function (i) {
				i.checked = (p.get(i.name) || '').split(',').indexOf(i.value) > -1;
			});
			[pmin, pmax].forEach(function (f) {
				f.value = /^\d+$/.test(p.get(f.name) || '') ? p.get(f.name) : '';
			});
			apply();
		};
		var toggle = function (on) {
			filter.classList.toggle('is-open', on);
			opener.setAttribute('aria-expanded', String(on));
		};
		filter.addEventListener('input', function () {
			apply(true);
		});
		filter.addEventListener('submit', function (e) {
			e.preventDefault();
		});
		opener.addEventListener('click', function () {
			toggle(!filter.classList.contains('is-open'));
		});
		$('.opt-filter-show', filter).addEventListener('click', function () {
			toggle(false);
			opener.scrollIntoView({ block: 'center' });
		});
		$$('.opt-results .opt-reset').forEach(function (b) {
			b.addEventListener('click', function () {
				checks.forEach(function (i) {
					i.checked = false;
				});
				pmin.value = pmax.value = '';
				apply(true);
			});
		});
		/* На телефоне развёрнуты только «Для кого» и «Возраст ребёнка» */
		var fold = function () {
			$$('.opt-group', filter).forEach(function (g) {
				g.open = !small.matches || g.dataset.group === 'gender' || g.dataset.group === 'age';
			});
		};
		small.addEventListener('change', fold);
		fold();
		window.addEventListener('hashchange', read);
		read();
	}

	/* Галерея: миниатюра меняет большое фото */
	var galleries = $$('.opt-gallery');
	galleries.forEach(function (g) {
		var thumbs = $$('.opt-thumb', g),
			slides = $$('.opt-slide', g);
		thumbs.forEach(function (t, i) {
			t.addEventListener('click', function () {
				press(thumbs, t);
				slides.forEach(function (s, k) {
					s.hidden = k !== i;
				});
			});
		});
	});

	/* Цвет оправы меняет весь набор фото */
	var colors = $$('.opt-color');
	colors.forEach(function (c, i) {
		c.addEventListener('click', function () {
			press(colors, c);
			$('.opt-colors legend b').textContent = c.dataset.name;
			galleries.forEach(function (g, k) {
				g.hidden = k !== i;
			});
		});
	});

	/* Вкладки */
	var tabs = $$('.opt-tab');
	var openTab = function (t) {
		tabs.forEach(function (x) {
			x.setAttribute('aria-selected', String(x === t));
			x.tabIndex = x === t ? 0 : -1;
			document.getElementById(x.getAttribute('aria-controls')).hidden = x !== t;
		});
	};
	tabs.forEach(function (t, i) {
		t.addEventListener('click', function () {
			openTab(t);
		});
		t.addEventListener('keydown', function (e) {
			if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
			var n = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
			openTab(n);
			n.focus();
		});
	});

	/* Вопросы. common.js закрывает остальные ответы, а здесь открытыми могут быть несколько,
	   поэтому клик перехватываем раньше него */
	var page = $('.opt-page');
	if (page) {
		page.addEventListener(
			'click',
			function (e) {
				var h = e.target.closest('.item-question__head');
				if (!h) return;
				e.stopPropagation();
				h.setAttribute('aria-expanded', String(h.parentNode.classList.toggle('active')));
			},
			true,
		);
	}

	/* Пара «оправа + линзы». Покупатель выбрал один товар и ушёл за вторым: первый помним до закрытия вкладки */
	var pair = {
		get: function () {
			try {
				return JSON.parse(sessionStorage.getItem('opt-pair'));
			} catch (e) {
				return null;
			}
		},
		set: function (v) {
			try {
				if (v) sessionStorage.setItem('opt-pair', JSON.stringify(v));
				else sessionStorage.removeItem('opt-pair');
			} catch (e) {
				/* хранилище запрещено: работаем без памяти о паре */
			}
		},
	};
	var pairBar = function () {
		var p = pair.get();
		$$('.opt-pair').forEach(function (b) {
			b.hidden = !p || p.type !== b.dataset.pair;
			if (!b.hidden) $('.opt-pair__name', b).textContent = p.name + (p.color ? ', ' + p.color : '') + ', ' + p.price;
		});
	};
	$$('.opt-pair__off').forEach(function (b) {
		b.addEventListener('click', function () {
			pair.set(null);
			pairBar();
		});
	});
	window.addEventListener('pageshow', pairBar);
	pairBar();

	/* Форма «Не знаете, что выбрать?»: после отправки сайт сам открывает /spasibo/ */
	var help = $('.opt-help');
	if (help) {
		help.addEventListener('wpcf7mailsent', function () {
			goal('optika_help_sent');
		});
	}

	/* Заявка */
	var modal = $('.opt-modal'),
		form = modal && $('form', modal);
	if (!form) return;

	var done = $('.opt-done', modal),
		city = $('.opt-city', modal),
		item = null;
	var f = function (n) {
		return form.elements[n];
	};
	/* Какой второй товар добавлен в заявку: glass, frame или ничего */
	var added = function () {
		if (item.type === 'frame' && f('_o-frame-set').value === 'Оправа и линзы') return 'glass';
		if (item.type === 'glass' && f('_o-glass-set').value === 'Линзы и оправа') return 'frame';
		return '';
	};
	var picture = function () {
		var src = item.colors[f('_o-color').value] || item.image,
			box = $('.opt-order__pic', form),
			img = $('img', box);
		if (!src) {
			box.textContent = '';
			return;
		}
		if (!img) {
			img = new Image();
			img.alt = '';
			box.appendChild(img);
		}
		if (img.getAttribute('src') !== src) img.src = src;
	};
	/* Видимые поля → скрытые, которые уйдут менеджеру. Чего посетитель не видел, приходит пустым */
	var sync = function () {
		var add = added(),
			recipe = item.type !== 'frame' || add === 'glass',
			delivery = f('_o-get').value === $('[data-delivery]', form).value;
		$$('.opt-when', form).forEach(function (el) {
			el.hidden = el.dataset.for !== item.type;
		});
		$$('.opt-add', form).forEach(function (el) {
			el.hidden = el.dataset.add !== add;
		});
		$('.opt-recipe', form).hidden = !recipe;
		city.hidden = !delivery;
		f('order-city').disabled = !delivery;
		f('order-color').value = item.type === 'frame' ? f('_o-color').value : '';
		f('order-set').value = item.type === 'contact' ? '' : f('_o-' + item.type + '-set').value;
		f('order-add').value = add ? f('_o-add-' + add).value : '';
		f('order-recipe').value = recipe ? f('_o-recipe').value : '';
		f('order-get').value = f('_o-get').value;
		picture();
	};
	var fromButton = function (b) {
		var list = {},
			on = b.closest('.opt-info') && $('.opt-color[aria-pressed="true"]');
		JSON.parse(b.dataset.colors || '[]').forEach(function (c) {
			list[c.name] = c.image;
		});
		return {
			type: b.dataset.order,
			name: b.dataset.name,
			article: b.dataset.article,
			price: b.dataset.price,
			url: b.dataset.url,
			image: b.dataset.image,
			colors: list,
			color: on ? on.dataset.name : b.dataset.color || Object.keys(list)[0] || '',
		};
	};
	var remember = function (it) {
		pair.set({ type: it.type, name: it.name, price: it.price, color: it.color });
	};
	var open = function (b) {
		item = fromButton(b);
		form.hidden = false;
		done.hidden = true;
		$('.opt-order__name', form).textContent = item.name;
		$('.opt-order__price', form).textContent = item.price;
		f('order-item').value = item.name;
		f('order-article').value = item.article;
		f('order-price').value = item.price;
		f('order-url').value = item.url;
		f('_o-color').textContent = '';
		Object.keys(item.colors).forEach(function (c) {
			f('_o-color').add(new Option(c, c, false, c === item.color));
		});
		/* Если вторая половина пары уже выбрана, сразу добавляем её в заявку */
		var p = pair.get(),
			ok = p && ((item.type === 'frame' && p.type === 'glass') || (item.type === 'glass' && p.type === 'frame'));
		['_o-frame-set', '_o-glass-set'].forEach(function (n) {
			f(n)[ok ? 1 : 0].checked = true;
		});
		['_o-recipe', '_o-get'].forEach(function (n) {
			f(n)[0].checked = true;
		});
		['_o-add-glass', '_o-add-frame'].forEach(function (n) {
			$$('[data-own]', f(n)).forEach(function (o) {
				o.remove();
			});
			f(n).selectedIndex = 0;
		});
		if (ok) {
			var v = p.name + (p.color ? ', ' + p.color : ''),
				o = new Option(v + ', ' + p.price, v, true, true);
			o.dataset.own = '';
			f('_o-add-' + p.type).add(o, 1);
			o.selected = true;
		}
		f('accept').checked = false;
		$('.wpcf7-response-output', form).textContent = '';
		sync();
		modal.showModal();
		modal.scrollTop = 0;
		goal('optika_order_open');
	};

	$$('[data-order]').forEach(function (b) {
		b.addEventListener('click', function () {
			open(b);
		});
	});
	form.addEventListener('change', sync);
	/* Ссылки «Подобрать линзы» и «Подобрать оправу»: запоминаем текущий товар */
	$$('.opt-to-pair').forEach(function (a) {
		a.addEventListener('click', function () {
			if (modal.contains(a)) {
				item.color = f('_o-color').value;
				remember(item);
				modal.close();
				/* Ссылка может вести на эту же страницу: тогда она не перезагрузится */
				pairBar();
			} else {
				remember(fromButton($('.opt-info [data-order]')));
			}
		});
	});
	$$('.opt-close', modal).forEach(function (b) {
		b.addEventListener('click', function () {
			modal.close();
		});
	});
	/* Закрываем, только если нажали и отпустили вне окна: выделение текста мышью окно не закрывает */
	var pressed = null;
	modal.addEventListener('mousedown', function (e) {
		pressed = e.target;
	});
	modal.addEventListener('click', function (e) {
		if (e.target === modal && pressed === modal) modal.close();
	});

	/* Отправляет Contact Form 7, здесь только показываем итог */
	var person = {};
	modal.addEventListener('wpcf7mailsent', function () {
		['your-name', 'your-tel'].forEach(function (n) {
			person[n] = f(n).value;
		});
		form.hidden = true;
		done.hidden = false;
		if (item.type !== 'contact') {
			pair.set(null);
			pairBar();
		}
		$('.opt-close', done).focus();
		goal('optika_order_sent');
	});
	/* После отправки Contact Form 7 очищает форму: имя и телефон возвращаем для следующей заявки */
	form.addEventListener('reset', function () {
		setTimeout(function () {
			Object.keys(person).forEach(function (n) {
				f(n).value = person[n];
			});
		}, 0);
	});
	var tell = function () {
		$('.wpcf7-response-output', form).scrollIntoView({ block: 'nearest' });
	};
	['wpcf7invalid', 'wpcf7mailfailed', 'wpcf7spam', 'wpcf7aborted'].forEach(function (name) {
		modal.addEventListener(name, function () {
			/* Отметки у полей плагин ставит сразу после этого события */
			setTimeout(function () {
				var bad = name === 'wpcf7invalid' && $('input.wpcf7-not-valid', form);
				if (bad) bad.focus();
				else tell();
			}, 50);
		});
	});
	/* Обрыв связи: Contact Form 7 молча остаётся в состоянии «отправляется» */
	window.addEventListener('unhandledrejection', function () {
		if (!form.wpcf7 || form.wpcf7.status !== 'submitting') return;
		form.wpcf7.status = 'failed';
		form.setAttribute('data-status', 'failed');
		form.classList.remove('submitting');
		form.classList.add('failed');
		$('.wpcf7-response-output', form).textContent = modal.dataset.fail;
		tell();
	});
})();
