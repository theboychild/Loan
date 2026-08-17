<?php $pageTitle = 'Loan Management System'; include __DIR__ . '/web_includes/web_header.php'; ?>
<style>
/* Contact info card overrides */
.contact-info-card { color: #000 !important; margin-bottom: 1.2rem; }
.contact-info-card .info-header { display: flex; align-items: center; gap: 0.5em; margin-bottom: 0.2em; }
.contact-info-card h3 { color: #1565c0 !important; margin: 0; font-size: 1.1em; font-weight: 600; display: inline; }
.contact-info-card .info-icon, .contact-info-card .info-icon i { color: #1565c0 !important; font-size: 1.2em; display: inline-flex; align-items: center; }
.contact-info-card p { color: #000 !important; margin: 0.2em 0 0 0; }
.contact-info-card a { color: #000 !important; text-decoration: none !important; transition: color 150ms ease, transform 150ms ease; }
.contact-info-card a:hover { color: #1565c0 !important; text-decoration: underline !important; transform: translateY(-2px); }

/* Redesigned Send Message button */
.contact-form .btn-primary {
  background: linear-gradient(90deg, #1565c0 0%, #42a5f5 100%);
  color: #fff !important;
  border: none;
  border-radius: 25px;
  padding: 0.7em 2.2em;
  font-size: 1.08em;
  font-weight: 600;
  box-shadow: 0 2px 8px rgba(21,101,192,0.08);
  transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
}
.contact-form .btn-primary:hover, .contact-form .btn-primary:focus {
  background: linear-gradient(90deg, #42a5f5 0%, #1565c0 100%);
  color: #fff !important;
  transform: translateY(-2px) scale(1.04);
  box-shadow: 0 4px 16px rgba(21,101,192,0.13);
}
</style>
<main>
    <section class="page-header">
      <div class="container">
        <h1>Contact Us</h1>
        <p>Get in touch with our team for inquiries and consultations</p>
      </div>
    </section>

    <section class="contact-section">
      <div class="container">
        <div class="contact-wrapper">
          <div class="contact-form-wrapper">
            <h2>Send us a Message</h2>
            <div id="contact-status" aria-live="polite" style="margin-bottom:1rem"></div>
            <form id="contactForm" action="api/contact_submit.php" method="POST" class="contact-form">
              <div class="form-group"><label for="name">Full Name *</label><input type="text" name="name" id="name" class="form-control" required></div>
              <div class="form-group"><label for="email">Email Address *</label><input type="email" name="email" id="email" class="form-control" required></div>
              <div class="form-group"><label for="phone">Phone Number</label><input type="tel" name="phone" id="phone" class="form-control"></div>
              <div class="form-group"><label for="subject">Subject *</label><input type="text" name="subject" id="subject" class="form-control" required></div>
              <div class="form-group"><label for="message">Message *</label><textarea name="message" id="message" class="form-control" rows="6" required></textarea></div>
              <button type="submit" class="btn btn-primary">Send Message</button>
            </form>
            <script>
            (function(){
              const form = document.getElementById('contactForm');
              const status = document.getElementById('contact-status');
              form.addEventListener('submit', function(e){
                e.preventDefault();
                status.innerHTML = '<div class="alert alert-info">Sending...</div>';
                const data = new FormData(form);
                fetch(form.action, {
                  method: 'POST',
                  body: data,
                  credentials: 'same-origin'
                }).then(r=>r.json()).then(res=>{
                  if(res && res.success){
                    status.innerHTML = '<div class="alert alert-success">'+(res.message || 'Message sent successfully. We will get back to you shortly.')+'</div>';
                    form.reset();
                  } else {
                    status.innerHTML = '<div class="alert alert-danger">'+(res.message || 'Failed to send message.')+'</div>';
                  }
                }).catch(err=>{
                  console.error(err);
                  status.innerHTML = '<div class="alert alert-danger">Network error. Try again later.</div>';
                });
              });
            })();
            </script>
          </div>

          <div class="contact-details-wrapper">
            <h2>Contact Information</h2>
            <div class="contact-info-card"><div class="info-header"><span class="info-icon"><i class="fas fa-map-marker-alt"></i></span><h3>Office Location</h3></div><p><a href="https://www.google.com/maps?q=Namungoona+next+Total+Fuel+Station+Kampala+Uganda" target="_blank" style="color:inherit;text-decoration:underline;">Namungoona next Total Fuel Station<br>Kampala, Uganda</a></p></div>
            <div class="contact-info-card"><div class="info-header"><span class="info-icon"><i class="fas fa-phone"></i></span><h3>Phone Numbers</h3></div><p><a href="tel:+25670000000">+256 700 0000000</a><br><a href="tel:+25670000000">+256 7000000000</a></p></div>
            <div class="contact-info-card"><div class="info-header"><span class="info-icon"><i class="fas fa-envelope"></i></span><h3>Email</h3></div><p><a href="mailto:support@yourdomain.com">support@yourdomain.com</a></p></div>
            <div class="contact-info-card"><div class="info-header"><span class="info-icon"><i class="fas fa-briefcase"></i></span><h3>LinkedIn</h3></div><p><a href="https://www.linkedin.com/company/the/" target="_blank">Loan Management System</a></p></div>

          </div>
        </div>
      </div>
    </section>
<br>
    <section class="cta-section">
      <div class="container">
        <h2>We Look Forward to Hearing From You</h2>
        <p>Our team is ready to assist with your property management needs.</p>
      </div>
    </section>
  </main>

<?php include __DIR__ . '/web_includes/web_footer.php'; ?>
