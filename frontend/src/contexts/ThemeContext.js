"use client";

import { createContext, useContext, useEffect, useSyncExternalStore } from "react";

const ThemeContext = createContext({
  theme: "savanna",
  toggleTheme: () => {},
  setTheme: () => {},
  mounted: false,
});

export const THEMES = {
  SAVANNA: "savanna",
  CANOPY: "canopy",
};

const THEME_STORAGE_KEY = "sh3-theme";

function subscribe(callback) {
  if (typeof window === "undefined") return () => {};
  window.addEventListener("storage", callback);
  window.addEventListener("sh3-theme-change", callback);
  return () => {
    window.removeEventListener("storage", callback);
    window.removeEventListener("sh3-theme-change", callback);
  };
}

function getSnapshot() {
  if (typeof window === "undefined") return "savanna";
  try {
    const saved = localStorage.getItem(THEME_STORAGE_KEY);
    return saved === "canopy" ? "canopy" : "savanna";
  } catch {
    return "savanna";
  }
}

function getServerSnapshot() {
  return "savanna";
}

function subscribeMounted() {
  return () => {};
}

function getMountedSnapshot() {
  return true;
}

function getMountedServerSnapshot() {
  return false;
}

export function ThemeProvider({ children }) {
  const theme = useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot);
  const mounted = useSyncExternalStore(subscribeMounted, getMountedSnapshot, getMountedServerSnapshot);

  useEffect(() => {
    document.documentElement.setAttribute("data-theme", theme);
  }, [theme]);

  const setTheme = (nextTheme) => {
    const valid = nextTheme === "canopy" ? "canopy" : "savanna";
    try {
      localStorage.setItem(THEME_STORAGE_KEY, valid);
      document.documentElement.setAttribute("data-theme", valid);
      window.dispatchEvent(new Event("sh3-theme-change"));
    } catch {
      // ignore
    }
  };

  const toggleTheme = () => {
    setTheme(theme === "savanna" ? "canopy" : "savanna");
  };

  return (
    <ThemeContext.Provider value={{ theme, toggleTheme, setTheme, mounted }}>
      {children}
    </ThemeContext.Provider>
  );
}

export function useTheme() {
  return useContext(ThemeContext);
}
