const form = document.querySelector('[data-register-form]');

if (form) {
  const roleInputs = form.querySelectorAll('input[name="role"]');
  const sections = form.querySelectorAll('[data-role-section]');

  const syncRoleSections = () => {
    const selectedRole = form.querySelector('input[name="role"]:checked')?.value || 'customer';

    sections.forEach((section) => {
      section.classList.toggle('is-active', section.dataset.roleSection === selectedRole);
    });
  };

  roleInputs.forEach((input) => {
    input.addEventListener('change', syncRoleSections);
  });

  syncRoleSections();
}
