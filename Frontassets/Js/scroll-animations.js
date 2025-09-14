// Scroll animation functionality
document.addEventListener('DOMContentLoaded', function() {
  // Get all elements to animate
  const animatedElements = document.querySelectorAll('.animate-on-scroll');
  
  // Function to check if element is in viewport
  function isInViewport(element) {
    const rect = element.getBoundingClientRect();
    return (
      rect.top <= (window.innerHeight || document.documentElement.clientHeight) * 0.85 &&
      rect.bottom >= 0
    );
  }
  
  // Function to handle scroll events
  function handleScroll() {
    animatedElements.forEach(element => {
      if (isInViewport(element)) {
        element.classList.add('animated');
      }
    });
  }
  
  // Initial check on page load
  handleScroll();
  
  // Listen for scroll events
  window.addEventListener('scroll', handleScroll);
  
  // Optional: Add resize listener to handle viewport changes
  window.addEventListener('resize', handleScroll);
});