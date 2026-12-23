const menu = document.querySelector('#menu');
const navigation = document.querySelector('#navigation');
function setMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
    navigation.classList.toggle('open', open);
}
menu.addEventListener('click', () => setMenu(!navigation.classList.contains('open')));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && navigation.classList.contains('open')) {
        setMenu(false);
        menu.focus();
    }
});
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.querySelector('button').textContent.trim() + '?')) event.preventDefault();
    });
});

function storyLink(story) {
    const link = document.createElement('a');
    link.className = 'story';
    link.href = '/news/' + story.slug;
    const date = document.createElement('small');
    date.textContent = new Date(story.published_at.replace(' ', 'T')).toLocaleDateString('ru-RU', {
        day: 'numeric', month: 'long', year: 'numeric'
    }).replace(/\sг\.$/, '');
    const title = document.createElement('h3');
    title.textContent = story.title;
    const summary = document.createElement('p');
    summary.textContent = story.summary;
    const content = document.createElement('div');
    content.append(title, summary);
    link.append(date, content);
    if (Number(story.illustrated)) {
        const photo = document.createElement('img');
        photo.src = '/picture/' + story.id;
        photo.alt = story.alt;
        photo.className = 'thumb';
        link.append(photo);
    }
    link.append(document.querySelector('.bar .btn svg').cloneNode(true));
    return link;
}

const filters = document.querySelector('.filters');
if (filters) {
    const feed = document.querySelector('#feed');
    const more = document.querySelector('#more');
    const status = document.querySelector('#status');
    let page = Number(more.dataset.page);
    let pending;
    let timer;
    async function load(append) {
        clearTimeout(timer);
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        const params = new URLSearchParams(new FormData(filters));
        const next = append ? page + 1 : 1;
        params.set('page', next);
        status.textContent = 'Загрузка…';
        try {
            const response = await fetch('/feed?' + params, {signal: controller.signal});
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (!append) {
                feed.replaceChildren();
                history.replaceState(null, '', '/news?' + params);
            }
            feed.append(...result.stories.map(storyLink));
            more.hidden = !result.more;
            status.textContent = feed.children.length ? '' : 'Новостей не найдено. Измените запрос или месяц.';
            page = next;
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Не удалось получить новости. Повторите поиск.';
        } finally {
            if (pending === controller) pending = null;
        }
    }
    filters.addEventListener('submit', event => { event.preventDefault(); load(false); });
    filters.addEventListener('input', () => {
        pending?.abort();
        clearTimeout(timer);
        more.hidden = true;
        timer = setTimeout(() => load(false), 240);
    });
    more.addEventListener('click', event => { event.preventDefault(); if (!pending) load(true); });
    const observer = new IntersectionObserver(entries => {
        if (entries[0].isIntersecting && !more.hidden && !pending && window.scrollY > 0) load(true);
    });
    observer.observe(more);
}
