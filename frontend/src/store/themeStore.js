import { create } from 'zustand'

// Day/night mode. The initial class on <html> is set in index.html before paint.
export const useTheme = create((set, get) => ({
  dark: document.documentElement.classList.contains('dark'),
  toggle: () => {
    const dark = !get().dark
    document.documentElement.classList.toggle('dark', dark)
    // The phone browser's own bar matches the page (same colours as in index.html)
    document.querySelector('meta[name="theme-color"]').content = dark ? '#0b0b0c' : '#f7f2e9'
    try {
      localStorage.setItem('rd-theme', dark ? 'dark' : 'light')
    } catch {
      /* storage blocked: theme still switches for this visit */
    }
    set({ dark })
  },
}))
