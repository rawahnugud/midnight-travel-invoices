(function () {
  'use strict';

  function byId(id) { return document.getElementById(id); }
  function all(sel, el) { return (el || document).querySelectorAll(sel); }
  function one(sel, el) { return (el || document).querySelector(sel); }

  // Mobile sidebar toggle
  var sidebarToggle = byId('sidebar-toggle');
  var sidebarBackdrop = byId('sidebar-backdrop');
  var sidebar = byId('sidebar');
  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
      document.body.classList.toggle('sidebar-open');
    });
    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', function () {
        document.body.classList.remove('sidebar-open');
      });
    }
    if (sidebar) {
      all('a', sidebar).forEach(function (link) {
        link.addEventListener('click', function () {
          document.body.classList.remove('sidebar-open');
        });
      });
    }
  }

  // Delete confirmation
  all('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!confirm(form.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Invoice editor. Keep fractional cents until the subtotal and tax are displayed.
  var lines = byId('editor-lines');
  if (lines) {
    var editor = byId('invoice-form');
    var nextIndex = lines.children.length;
    var money = new Intl.NumberFormat('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

    function hundredths(input) {
      return Math.round(Number(input.value) * 100);
    }

    function refreshInvoice() {
      var subtotal = 0;
      all('.editor-line', lines).forEach(function (row) {
        var amount = hundredths(one('.input-qty', row)) * hundredths(one('.input-price', row));
        subtotal += amount;
        one('.line-total', row).textContent = money.format(amount / 10000);
        one('.remove-line', row).disabled = lines.children.length === 1;
      });
      var taxCents = Math.round(subtotal * hundredths(byId('tax_rate')) / 1000000);
      var discountCents = hundredths(byId('discount_amount'));
      byId('editor-subtotal').textContent = money.format(subtotal / 10000);
      byId('editor-tax').textContent = money.format(taxCents / 100);
      byId('editor-discount').textContent = money.format(discountCents / 100);
      byId('editor-total').textContent = byId('currency').value + ' ' +
        money.format((subtotal + (taxCents - discountCents) * 100) / 10000);
    }

    byId('add-line').addEventListener('click', function () {
      var row = lines.firstElementChild.cloneNode(true);
      all('input', row).forEach(function (input) {
        input.name = input.name.replace(/^items\[\d+\]/, 'items[' + nextIndex + ']');
        input.defaultValue = input.value = input.classList.contains('input-qty') ? '1' : '';
      });
      nextIndex++;
      lines.appendChild(row);
      refreshInvoice();
      one('input', row).focus();
    });
    lines.addEventListener('click', function (event) {
      if (event.target.matches('.remove-line') && lines.children.length > 1) {
        var row = event.target.closest('.editor-line');
        var neighbour = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        refreshInvoice();
        one('input', neighbour).focus();
      }
    });
    editor.addEventListener('input', function (event) {
      if (event.target.type === 'number') refreshInvoice();
    });
    editor.addEventListener('change', refreshInvoice);
    window.addEventListener('pageshow', refreshInvoice);
    refreshInvoice();
  }

  // User modal: add / edit
  var openAdd = byId('open-add-user');
  var userModal = byId('user-modal');
  var userForm = byId('user-form');
  var modalTitle = byId('user-modal-title');
  var modalUsername = byId('modal-username');
  var modalEmail = byId('modal-email');
  var modalPassword = byId('modal-password');
  var modalPasswordLabel = byId('modal-password-label');
  var modalPasswordGroup = byId('modal-password-group');
  var modalPasswordSectionTitle = byId('modal-password-section-title');
  var modalPasswordConfirm = byId('modal-password-confirmation');
  var modalPasswordConfirmLabel = byId('modal-password-confirm-label');
  var modalPasswordHint = byId('modal-password-hint');
  var modalRole = byId('modal-role');
  var userId = byId('user-id');
  var userMethod = byId('user-method');

  function showUserModal(edit) {
    if (!userModal) return;
    var titleAdd = userModal.getAttribute('data-title-add') || 'Add User';
    var titleEdit = userModal.getAttribute('data-title-edit') || 'Edit User';
    var labelPw = userModal.getAttribute('data-label-password') || 'Password';
    var labelNewPw = userModal.getAttribute('data-label-new-password') || 'New password';
    var sectionPwAdd = userModal.getAttribute('data-section-password-add') || 'Set password';
    var sectionPwEdit = userModal.getAttribute('data-section-password-edit') || 'Change password';
    var labelConfirmPw = userModal.getAttribute('data-label-confirm-password') || 'Confirm password';
    var labelConfirmNew = userModal.getAttribute('data-label-confirm-new-password') || 'Confirm new password';
    var storeUrl = (userForm && userForm.getAttribute('data-store-url')) || '/users';
    if (modalPassword) modalPassword.value = '';
    if (modalPasswordConfirm) modalPasswordConfirm.value = '';
    if (edit) {
      modalTitle.textContent = titleEdit;
      userForm.action = edit.url || ('/users/' + edit.id);
      if (userMethod) userMethod.value = 'PUT';
      if (userId) userId.value = edit.id;
      if (modalUsername) modalUsername.value = edit.username || '';
      if (modalEmail) modalEmail.value = edit.email || '';
      if (modalPasswordGroup) {
        modalPasswordGroup.style.display = 'block';
        modalPasswordGroup.classList.add('is-edit-mode');
      }
      if (modalPasswordSectionTitle) modalPasswordSectionTitle.textContent = sectionPwEdit;
      if (modalPasswordLabel) modalPasswordLabel.textContent = labelNewPw;
      if (modalPasswordConfirmLabel) modalPasswordConfirmLabel.textContent = labelConfirmNew;
      if (modalPasswordHint) modalPasswordHint.removeAttribute('hidden');
      if (modalPassword) {
        modalPassword.removeAttribute('disabled');
        modalPassword.removeAttribute('required');
        modalPassword.setAttribute('name', 'password');
      }
      if (modalPasswordConfirm) {
        modalPasswordConfirm.removeAttribute('required');
        modalPasswordConfirm.removeAttribute('disabled');
      }
      if (modalRole) modalRole.value = edit.role || 'staff';
    } else {
      modalTitle.textContent = titleAdd;
      userForm.action = storeUrl;
      if (userMethod) userMethod.value = 'POST';
      if (userId) userId.value = '';
      if (modalUsername) modalUsername.value = '';
      if (modalEmail) modalEmail.value = '';
      if (modalPasswordGroup) {
        modalPasswordGroup.style.display = 'block';
        modalPasswordGroup.classList.remove('is-edit-mode');
      }
      if (modalPasswordSectionTitle) modalPasswordSectionTitle.textContent = sectionPwAdd;
      if (modalPasswordLabel) modalPasswordLabel.textContent = labelPw;
      if (modalPasswordConfirmLabel) modalPasswordConfirmLabel.textContent = labelConfirmPw;
      if (modalPasswordHint) modalPasswordHint.setAttribute('hidden', '');
      if (modalPassword) {
        modalPassword.removeAttribute('disabled');
        modalPassword.setAttribute('required', 'required');
        modalPassword.setAttribute('name', 'password');
      }
      if (modalPasswordConfirm) {
        modalPasswordConfirm.removeAttribute('disabled');
        modalPasswordConfirm.setAttribute('required', 'required');
      }
      if (modalRole) modalRole.value = 'staff';
    }
    userModal.style.display = 'flex';
    if (modalUsername) {
      try { modalUsername.focus(); } catch (err) { /* ignore */ }
    }
  }

  function hideUserModal() {
    if (userModal) userModal.style.display = 'none';
  }

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || !userModal) return;
    if (userModal.style.display === 'flex') hideUserModal();
  });

  if (openAdd) openAdd.addEventListener('click', function () { showUserModal(false); });
  all('.edit-user-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showUserModal({
        id: btn.getAttribute('data-id'),
        url: btn.getAttribute('data-url'),
        username: btn.getAttribute('data-username'),
        email: btn.getAttribute('data-email') || '',
        role: btn.getAttribute('data-role'),
      });
    });
  });
  if (userModal) {
    one('.modal-backdrop', userModal).addEventListener('click', hideUserModal);
    one('.close-modal', userModal).addEventListener('click', hideUserModal);
  }
})();
