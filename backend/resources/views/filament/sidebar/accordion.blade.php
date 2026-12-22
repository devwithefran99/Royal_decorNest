{{-- Sidebar accordion: on every page load only the current page's group is open,
     and opening a group closes the others. Uses Filament's own sidebar store. --}}
<script>
    (() => {
        const KEY = 'filament:sidebar:collapsed_groups'
        const groups = () => [...document.querySelectorAll('.fi-main-sidebar .fi-sidebar-group[data-group-label]')]
            .map((el) => el.dataset.groupLabel)
            .filter(Boolean)
        const activeGroup = document.querySelector('.fi-main-sidebar .fi-sidebar-group.fi-active[data-group-label]')?.dataset.groupLabel
        const allExcept = (keep) => groups().filter((label) => label !== keep)

        // Before Alpine reads it, so the menu renders closed with no flicker.
        localStorage.setItem(KEY, JSON.stringify(allExcept(activeGroup)))

        document.addEventListener('alpine:initialized', () => {
            const store = window.Alpine?.store('sidebar')
            if (! store) return

            store.collapsedGroups = allExcept(activeGroup)

            const toggle = store.toggleCollapsedGroup.bind(store)
            store.toggleCollapsedGroup = (label) => {
                if (store.groupIsCollapsed(label)) {
                    store.collapsedGroups = allExcept(label)
                } else {
                    toggle(label)
                }
            }
        })
    })()
</script>
