AOS.init({
  duration: 800,
  once: true
});
feather.replace();

document.getElementById('reason').addEventListener('change', function() {
  const otherReasonContainer = document.getElementById('otherReasonContainer');
  if (this.value === 'Other') {
    otherReasonContainer.classList.remove('hidden');
    document.getElementById('otherReason').required = true;
  } else {
    otherReasonContainer.classList.add('hidden');
    document.getElementById('otherReason').required = false;
  }
});
