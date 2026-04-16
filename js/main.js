document.addEventListener('DOMContentLoaded', () => {
    // Mobile Menu Toggle
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    const navLinks = document.querySelector('.nav-links');

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');

            // Toggle icon between menu and x
            const icon = mobileMenuBtn.querySelector('i');
            if (navLinks.classList.contains('active')) {
                icon.classList.remove('bx-menu');
                icon.classList.add('bx-x');
            } else {
                icon.classList.remove('bx-x');
                icon.classList.add('bx-menu');
            }
        });
    }

    // Navbar Scrolled State
    const navbar = document.querySelector('.navbar');

    if (navbar) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }

    // Set active nav link based on current page
    const currentPath = window.location.pathname.split('/').pop();
    const navItems = document.querySelectorAll('.nav-links a');

    navItems.forEach(item => {
        item.classList.remove('active');
        const href = item.getAttribute('href');

        if (href === currentPath || (currentPath === '' && href === 'index.php')) {
            item.classList.add('active');
        }
    });

    // Quantity buttons logic (Cart page)
    const qtyBtns = document.querySelectorAll('.qty-btn');
    qtyBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const input = e.target.parentElement.querySelector('input');
            if (!input) return;

            let val = parseInt(input.value);
            if (e.target.innerText === '+') {
                val++;
            } else if (e.target.innerText === '-' && val > 1) {
                val--;
            }
            input.value = val;
        });
    });

    // Search popover
    const searchToggle = document.getElementById('search-toggle');
    const searchPopover = document.getElementById('search-popover');
    if (searchToggle && searchPopover) {
        const input = searchPopover.querySelector('input[name="q"]');
        const close = () => {
            searchPopover.classList.remove('active');
            searchPopover.setAttribute('aria-hidden', 'true');
        };
        const open = () => {
            searchPopover.classList.add('active');
            searchPopover.setAttribute('aria-hidden', 'false');
            input?.focus();
        };

        searchToggle.addEventListener('click', (e) => {
            e.preventDefault();
            if (searchPopover.classList.contains('active')) close();
            else open();
        });

        document.addEventListener('click', (e) => {
            const t = e.target;
            if (!(t instanceof Element)) return;
            if (searchPopover.contains(t) || searchToggle.contains(t)) return;
            close();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') close();
        });
    }
});
