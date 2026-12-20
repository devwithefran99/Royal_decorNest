import { create } from 'zustand'

// Day/night mode. The initial class on <html> is set in index.html before paint.
export const useTheme = create((set, get) => ({
  dark: document.documentElement.classList.contains('dark'),
  toggle: () => {
    const dark = !get().dark
    document.documentElement.classList.toggle('dark', dark)
    try {
      localStorage.setItem('rd-theme', dark ? 'dark' : 'light')
    } catch {
      /* storage blocked: theme still switches for this visit */
    }
    set({ dark })
  },
}))
