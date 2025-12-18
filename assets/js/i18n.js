(function(){
    const storageKey = 'site_lang';
    const defaultLang = 'en';

    function getNested(obj, path) {
        return path.split('.').reduce((o, k) => (o && o[k] !== undefined) ? o[k] : null, obj);
    }

    function applyTranslations(i18n) {
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.dataset.i18n;
            const val = getNested(i18n, key);
            if (val === null) return; // nothing to set

            if (el.tagName.toLowerCase() === 'input' || el.tagName.toLowerCase() === 'textarea') {
                if (el.placeholder !== undefined) el.placeholder = val;
                else el.value = val;
            } else {
                // prefer innerHTML when there are child elements (like icons), otherwise textContent
                const hasChildren = el.children && el.children.length > 0;
                if (hasChildren) el.innerHTML = val;
                else el.textContent = val;
            }
        });
    }

    function updateToggleUI(lang){
        const btn = document.getElementById('lang-switcher');
        if(!btn) return;
        btn.textContent = lang === 'bn' ? 'বাংলা' : 'EN';
        btn.dataset.lang = lang;
    }

    async function loadLang(lang){
        try{
            const base = window.BASE_URL || '/';
            const res = await fetch(base + 'assets/lang/' + lang + '.json', {cache: 'no-store'});
            if(!res.ok) throw new Error('Could not load language file: ' + lang);
            const i18n = await res.json();
            window.__i18n = i18n;
            applyTranslations(i18n);
            localStorage.setItem(storageKey, lang);
            updateToggleUI(lang);
        }catch(err){
            console.error(err);
        }
    }

    function toggleLanguage(){
        const current = localStorage.getItem(storageKey) || defaultLang;
        const next = current === 'en' ? 'bn' : 'en';
        setLanguage(next);
    }

    function setLanguage(lang){
        // sync both localStorage and cookie so server-side language selection
        // (which sets the `lang` cookie) and client-side scripts remain consistent.
        try{ localStorage.setItem(storageKey, lang); }catch(e){}
        // set cookie for 30 days
        try{ document.cookie = 'lang=' + encodeURIComponent(lang) + ';path=/;max-age=' + (30*24*60*60); }catch(e){}
        loadLang(lang);
    }

    function init(){
        // prefer server cookie 'lang' (set by actions/change_language.php),
        // fall back to localStorage, then default
        function getCookie(name){
            const m = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)');
            return m ? decodeURIComponent(m.pop()) : null;
        }

        const saved = getCookie('lang') || localStorage.getItem(storageKey) || defaultLang;
        // load default then allow DOMContentLoaded to ensure elements exist
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => loadLang(saved));
        } else {
            loadLang(saved);
        }

        const btn = document.getElementById('lang-switcher');
        if(btn){
            btn.addEventListener('click', (e)=>{
                e.preventDefault();
                toggleLanguage();
            });
        }

        // expose API
        window.setLanguage = setLanguage;
        window.getCurrentLanguage = () => localStorage.getItem(storageKey) || defaultLang;
    }

    // auto-init when script loads
    init();
})();
