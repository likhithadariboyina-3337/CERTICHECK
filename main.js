/**
 * CertiCheck – Public Homepage & Verification Interactions
 * Vanilla JavaScript (no external frameworks)
 */

document.addEventListener('DOMContentLoaded', () => {
  const navToggle = document.getElementById('navToggle');
  const mobileDrawer = document.getElementById('mobileDrawer');
  const verifyForm = document.getElementById('verifyForm');
  const certificateInput = document.getElementById('certificateIdInput');
  const verifyFeedback = document.getElementById('verifyFeedback');
  const heroVerifyBtn = document.getElementById('heroVerifyBtn');

  // 1. Mobile Navigation Drawer Toggle
  if (navToggle && mobileDrawer) {
    navToggle.addEventListener('click', () => {
      const isOpen = mobileDrawer.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', String(isOpen));
    });

    mobileDrawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        mobileDrawer.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // 2. Hero "Verify Certificate" CTA focuses the verification input smoothly
  if (heroVerifyBtn && certificateInput) {
    heroVerifyBtn.addEventListener('click', () => {
      setTimeout(() => {
        certificateInput.focus();
      }, 350);
    });
  }

  // 3. Certificate Verification Form Validation (Submits to verify.php when valid)
  if (verifyForm && certificateInput) {
    verifyForm.addEventListener('submit', (e) => {
      const certId = certificateInput.value.trim();
      certificateInput.value = certId;

      if (!certId) {
        e.preventDefault();
        if (verifyFeedback) {
          verifyFeedback.className = 'verify-feedback show error';
          verifyFeedback.innerHTML =
            '<strong>Certificate ID required:</strong> Please enter a valid Certificate ID to check its authenticity.';
        }
        certificateInput.focus();
      }
    });
  }

  // 4. Update active navigation link based on scroll position (homepage only)
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav-menu .nav-link');

  if (sections.length > 0 && navLinks.length > 0) {
    const updateActiveNav = () => {
      let currentId = 'home';
      const scrollPos = window.scrollY + 120;

      sections.forEach((section) => {
        const top = section.offsetTop;
        const height = section.offsetHeight;
        if (scrollPos >= top && scrollPos < top + height) {
          currentId = section.getAttribute('id');
        }
      });

      navLinks.forEach((link) => {
        const href = link.getAttribute('href') || '';
        if (href.startsWith('#')) {
          link.classList.remove('active');
          if (href === `#${currentId}`) {
            link.classList.add('active');
          }
        }
      });
    };

    window.addEventListener('scroll', updateActiveNav, { passive: true });
  }
});
