import { createContext, useCallback, useMemo, useState } from 'react';
import ru from '../../i18n/ru';
import kk from '../../i18n/kk';

export const I18nContext = createContext(null);
const DICTS = { ru, kk };

export default function I18nProvider({ children }) {
  const [lang, setLangState] = useState(() => localStorage.getItem('akimai.lang') || 'ru');

  const setLang = useCallback((l) => {
    localStorage.setItem('akimai.lang', l);
    document.documentElement.lang = l;
    setLangState(l);
  }, []);

  const t = useCallback((key) => DICTS[lang]?.[key] ?? ru[key] ?? key, [lang]);
  const value = useMemo(() => ({ lang, setLang, t }), [lang, setLang, t]);

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}
