import AOS from 'aos';
import { createContext, useContext, useEffect, useMemo, useState } from 'react';

const STORAGE_KEY = 'replika_theme_prefs';

export const DEFAULT_PREFERENCES = {
    style: 'default',
    accent: 'blue',
    fontFamily: 'Poppins',
    fontSize: 'normal',
    reduceMotion: false,
    underlineLinks: false,
    wideSpacing: false,
};

const FONT_FAMILIES = {
    Poppins: '"Poppins", sans-serif',
    Nunito: 'var(--font-nunito)',
    Inter: '"Inter", sans-serif',
    'Plus Jakarta Sans': '"Plus Jakarta Sans", sans-serif',
    'Atkinson Hyperlegible': '"Atkinson Hyperlegible", sans-serif',
};

const FONT_SIZES = {
    small: '14px',
    normal: '16px',
    large: '17.5px',
    extraLarge: '19px',
};

const VALID_OPTIONS = {
    style: ['default', 'glass', 'dark', 'contrast'],
    accent: ['blue', 'emerald', 'indigo', 'amber', 'rose'],
    fontFamily: Object.keys(FONT_FAMILIES),
    fontSize: Object.keys(FONT_SIZES),
};

const ThemeContext = createContext(null);

function readPreferences() {
    try {
        const savedPreferences = JSON.parse(
            window.localStorage.getItem(STORAGE_KEY) || '{}',
        );

        return {
            ...DEFAULT_PREFERENCES,
            ...Object.fromEntries(
                Object.entries(savedPreferences).filter(([key, value]) => {
                    if (key in VALID_OPTIONS) {
                        return VALID_OPTIONS[key].includes(value);
                    }

                    return (
                        ['reduceMotion', 'underlineLinks', 'wideSpacing'].includes(
                            key,
                        ) && typeof value === 'boolean'
                    );
                }),
            ),
        };
    } catch (error) {
        console.error('Preferensi tampilan tidak dapat dibaca.', error);

        return DEFAULT_PREFERENCES;
    }
}

export function ThemeProvider({ children }) {
    const [preferences, setPreferences] = useState(readPreferences);

    useEffect(() => {
        const root = document.documentElement;
        root.dataset.themeStyle = preferences.style;
        root.dataset.accent = preferences.accent;
        root.dataset.reduceMotion = String(preferences.reduceMotion);
        root.dataset.underlineLinks = String(preferences.underlineLinks);
        root.dataset.wideSpacing = String(preferences.wideSpacing);
        root.style.fontSize = FONT_SIZES[preferences.fontSize];
        root.style.setProperty(
            '--font-family',
            FONT_FAMILIES[preferences.fontFamily],
        );

        try {
            window.localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify(preferences),
            );
        } catch (error) {
            console.error('Preferensi tampilan tidak dapat disimpan.', error);
        }
    }, [preferences]);

    useEffect(() => {
        AOS.init({
            duration: 600,
            once: true,
            disable: () =>
                document.documentElement.dataset.reduceMotion === 'true',
        });
    }, []);

    useEffect(() => {
        AOS.refreshHard();
    }, [preferences.reduceMotion]);

    const updatePreference = (key, value) => {
        setPreferences((currentPreferences) => ({
            ...currentPreferences,
            [key]: value,
        }));
    };

    const resetPreferences = () => {
        setPreferences(DEFAULT_PREFERENCES);
    };

    const contextValue = useMemo(
        () => ({
            preferences,
            updatePreference,
            resetPreferences,
        }),
        [preferences],
    );

    return (
        <ThemeContext.Provider value={contextValue}>
            {children}
        </ThemeContext.Provider>
    );
}

export function useTheme() {
    const context = useContext(ThemeContext);

    if (!context) {
        throw new Error('useTheme harus digunakan di dalam ThemeProvider.');
    }

    return context;
}
