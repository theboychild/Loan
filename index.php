<?php $pageTitle = 'Loan Management System'; include __DIR__ . '/web_includes/web_header.php'; ?>

  <main>
    <section class="hero-section home-hero">
      <div class="hero-brand">
        <h1 class="hero-title">Loan Management System</h1>
        <p class="hero-tagline"><strong>Optimizing Value</strong> • <strong>Enhancing Success</strong></p>
      </div>

      <div class="hero-content-professional">
        <p class="hero-subtitle"><strong>Your Trusted Partner</strong></p>
        <div style="display:flex;gap:0.6rem;justify-content:center;margin-top:0.8rem">
          <a href="services.php" class="btn btn-primary">Explore Our Services</a>
          <a href="about.php" class="btn btn-primary">Learn More</a>
        </div>
      </div>
    </section>

    <section class="why-choose-section">
      <div class="container">
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-number">100+</div>
            <div class="stat-label"><strong>Properties Managed</strong></div>
          </div>
          <div class="stat-card">
            <div class="stat-number">100%</div>
            <div class="stat-label"><strong>Client Satisfaction</strong></div>
          </div>
          <div class="stat-card">
            <div class="stat-number">10+</div>
            <div class="stat-label"><strong>Years Experience</strong></div>
          </div>
          <div class="stat-card">
            <div class="stat-number">Uganda</div>
            <div class="stat-label"><strong>Operating Region</strong></div>
          </div>
        </div>
      </div>
    </section>
<br>
    <section class="about-snapshot-section">
      <div class="container">
        <h2>Excellence in <strong>Property Management</strong></h2>
        <p><strong>Our System</strong> is committed to providing unparalleled property management services. We manage multiple properties within the Kampala metropolitan area, ensuring maximum value and minimal stress for our clients. We cover Namungoona, Kawempe, Seeta, Kyanja, Kigunga, Mukono and more.</p>
        <div class="text-center margin-top-2">
          <a href="about.php" class="btn btn-primary">Learn More About Us</a>
        </div>
      </div>
    </section>
<br>
    <section class="services-preview-section">
      <div class="container">
        <h2 class="section-title text-center">Our <strong>Core Offerings</strong></h2>
        <div class="service-cards">
          <div class="card">
            <h3><i class="fas fa-building"></i>
            Property Management</h3>
            <p><strong>Expert handling</strong> of tenant acquisition, rent collection, lease administration, and property maintenance.</p>
          </div>
          <div class="card">
            <h3><i class="fas fa-tools"></i>
            Facilities Management</h3>
            <p><strong>Comprehensive</strong> routine inspections, maintenance, energy management, and 24/7 emergency response.</p>
          </div>
          <div class="card">
            <h3><i class="fas fa-chart-line"></i>
            Real Estate Consultancy</h3>
            <p><strong>In-depth market analysis</strong>, property valuation, investment advisory, and legal compliance support.</p>
          </div>
        </div>
          <br>
        <div class="text-center margin-top-3">
          <a href="services.php" class="btn btn-primary">View All Services</a>
        </div>
      </div>
    </section>

    <section class="testimonials-section">
      <div class="container">
        <div class="section-header">
          <h2>What Our <strong>Clients Say</strong></h2>
        </div>
        <div class="testimonials-grid" id="testimonials-container">
          <!-- Testimonials loaded dynamically via JavaScript -->
        </div>
      </div>
    </section>

    <script>
      // Comprehensive testimonials library (30 unique testimonials)
      const allTestimonials = [
        {
          text: "Outstanding service delivery with transparent reporting and excellent communication throughout our partnership.",
          author: "Building Manager, Namungoona"
        },
        {
          text: "The team's attention to detail and prompt response to any issues have made managing my properties stress-free.",
          author: "Real Estate Investor"
        },
        {
          text: "Our management provides reliable and honest property services. Highly recommended for landlords in Kampala.",
          author: "Landlord, Kawaala"
        },
        {
          text: "Professional management with consistent updates and zero stress. My tenants are happier than ever.",
          author: "Apartment Owner, Kyanja"
        },
        {
          text: "Their proactive inspections and maintenance saved me from costly repairs. Truly dependable service.",
          author: "Commercial Property Manager, Kawempe"
        },
        {
          text: "Clear communication and honest reporting. I finally feel confident about my property investments.",
          author: "Investor, Mukono"
        },
        {
          text: "Our team handles everything seamlessly — from rent collection to legal compliance. Highly trustworthy.",
          author: "Landlord, Seeta"
        },
        {
          text: "Prompt responses and attention to detail make them stand out. My properties are in safe hands.",
          author: "Estate Owner, Kigunga"
        },
        {
          text: "Their energy management solutions cut my costs significantly. A partner that delivers real value.",
          author: "Commercial Property Owner, Kampala"
        },
        {
          text: "Efficient rent collection and clear monthly reports. I finally have peace of mind as a landlord.",
          author: "Landlord, Namungoona"
        },
        {
          text: "Their consultancy advice helped me make smarter property investments. Professional and insightful team.",
          author: "Investor, Mukono"
        },
        {
          text: "Reliable 24/7 support. Even emergencies are handled quickly and with care.",
          author: "Tenant, Kawempe"
        },
        {
          text: "This system transformed how I manage my estate. Organized, transparent, and always responsive.",
          author: "Estate Owner, Seeta"
        },
        {
          text: "From tenant acquisition to maintenance, everything is seamless. They truly optimize property value.",
          author: "Building Manager, Kyanja"
        },
        {
          text: "Honest communication and consistent follow-up. I trust them completely with my properties.",
          author: "Landlord, Kigunga"
        },
        {
          text: "Their legal compliance support saved me from potential disputes. Professional and thorough.",
          author: "Property Owner, Mukono"
        },
        {
          text: "The team's reporting is clear and easy to understand. I always know where my money goes.",
          author: "Investor, Kawempe"
        },
        {
          text: "They treat my properties like their own. Dependable and trustworthy management.",
          author: "Landlord, Namungoona"
        },
        {
          text: "Our services helped me expand my portfolio with confidence. Their market analysis is spot-on.",
          author: "Real Estate Investor, Kampala"
        },
        {
          text: "Tenant acquisition was fast and professional. My units never stay vacant for long.",
          author: "Apartment Owner, Seeta"
        },
        {
          text: "Their facilities management keeps everything running smoothly. I never worry about breakdowns anymore.",
          author: "Building Manager, Kawempe"
        },
        {
          text: "I appreciate their transparency. No hidden costs, just honest service.",
          author: "Landlord, Kawaala"
        },
        {
          text: "Their valuation reports gave me clarity on my property's worth. Excellent consultancy services.",
          author: "Investor, Mukono"
        },
        {
          text: "The team is always one step ahead. Preventive maintenance has saved me time and money.",
          author: "Estate Owner, Kyanja"
        },
        {
          text: "They respond quickly to tenant concerns, keeping everyone satisfied. Great communication.",
          author: "Property Manager, Kawempe"
        },
        {
          text: "I've worked with other firms, but none match their professionalism and reliability.",
          author: "Landlord, Kampala"
        },
        {
          text: "Their emergency response team is always available. I feel secure knowing they're on call.",
          author: "Tenant, Seeta"
        },
        {
          text: "They combine expertise with integrity. A rare find in property management.",
          author: "Investor, Namungoona"
        },
        {
          text: "They helped me navigate complex legal requirements with ease. Truly supportive consultancy.",
          author: "Landlord, Mukono"
        },
        {
          text: "Every report is detailed and accurate. I trust their numbers completely.",
          author: "Real Estate Investor, Kawempe"
        }
      ];

      // Function to shuffle array (Fisher-Yates)
      function shuffleArray(array) {
        const shuffled = [...array];
        for (let i = shuffled.length - 1; i > 0; i--) {
          const j = Math.floor(Math.random() * (i + 1));
          [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
        }
        return shuffled;
      }

      // Function to display 3 random testimonials
      function displayTestimonials() {
        const container = document.getElementById('testimonials-container');
        const shuffled = shuffleArray(allTestimonials);
        const selected = shuffled.slice(0, 3); // Get first 3 after shuffle

        container.innerHTML = selected.map(testimonial => `
          <div class="testimonial-card">
            <div class="testimonial-stars">
              <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="testimonial-text">"${testimonial.text}"</p>
            <div class="testimonial-author"><b>-${testimonial.author}</b></div>
          </div>
        `).join('');
      }

      // Load testimonials on page load
      document.addEventListener('DOMContentLoaded', displayTestimonials);

      // Auto-refresh of testimonials removed for stability
      // setInterval(displayTestimonials, 8000);
    </script>
<br>
    <section class="cta-section">
      <div class="container">
        <div class="cta-content">
          <h2>Ready to <strong>Transform</strong> Your Property Management?</h2>
          <p>Contact us today for a consultation and discover how we can <strong>optimize</strong> your property value.</p>
          <div class="cta-buttons">
            <a href="contact.php" class="btn btn-primary">Get Started</a>
            <a href="about.php" class="btn btn-primary">Why Choose Us?</a>
          </div>
        </div>
      </div>
    </section>
  </main>

<?php include __DIR__ . '/web_includes/web_footer.php'; ?>