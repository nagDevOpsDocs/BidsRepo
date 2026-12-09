<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Ardent Technologies Inc</title>
	<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&amp;display=swap" rel="stylesheet">
	<!-- favicons Icons -->
	<link rel="icon" type="image/png" href="assets/images/fav.png" />

	<!-- plugins css -->
	<link rel="stylesheet" href="assets/vendors/bootstrap/css/bootstrap.min.css">
	<link rel="stylesheet" href="assets/vendors/fontawesome/css/all.min.css">
	<link rel="stylesheet" href="assets/vendors/jarallax/jarallax.css">
	<link rel="stylesheet" href="assets/vendors/animate/animate.min.css">
	<link rel="stylesheet" href="assets/vendors/owl-carousel/assets/owl.carousel.min.css">
	<link rel="stylesheet" href="assets/vendors/owl-carousel/assets/owl.theme.default.min.css">
	<link rel="stylesheet" href="assets/vendors/youtube-popup/youtube-popup.css">
	<link rel="stylesheet" href="assets/vendors/ardent-icons/style.css">
	<link rel="stylesheet" href="assets/vendors/jquery-nice-select/css/nice-select.css">
	<!-- templates css -->
	<link rel="stylesheet" href="assets/css/style.css?ver2">
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>

<body>

	<div class="custom-cursor__cursor"></div>
	<div class="custom-cursor__cursor-two"></div>

	<div class="preloader">
		<div class="preloader__circle"></div>
	</div>

	<div class="page-wrapper" id="home">
		<div class="header-three">
			<nav class="main-menu sticky-header">
				<div class="container-fluid">
					<div class="main-menu__logo">
						<a href="index.html">
							<img src="assets/images/logo.png" alt="Ardent Technologies Inc">
						</a>
					</div><!-- /.main-menu__logo -->

					<div class="logodark">
						<a href="index.html">
							<img src="assets/images/logo-dark.png" alt="Ardent">
						</a>
					</div><!-- /.main-menu__logo -->

					<ul class="main-menu__list">
					<li><a href="index.html">Home</a></li>
					<li class="menu-item-has-children">
						<a href="aboutus.html">About us</a>
						<ul>
							<li><a href="aboutus.html">Our Story</a></li>
							<li><a href="clients.html">Clients</a></li>
							<li><a href="certifications.html">Certifications</a></li>
						</ul>
					</li>
					<li><a href="core-competencies.html">Competencies</a></li>
					<li class="menu-item-has-children">
						<a href="federal-contract-vehicles.html">Contracting</a>
						<ul>
							<li><a href="federal-contract-vehicles.html">Federal Contract Vehicles</a></li>
							<li><a href="state-and-local-contracts.html">State and Local Contracts</a></li>
							<li><a href="naics-codes.html">NAICS Codes</a></li>
							<li><a href="assets/images/ardent-capability-statement-ver2.pdf" target="_blank">Capability Statement</a></li>
						</ul>
					</li>
					<li class="menu-item-has-children">
						<a href="benefits.html">Careers</a>
						<ul>
							<li><a href="benefits.html">Benefits</a></li>
							<li><a href="job-opportunities.html">Job Opportunities</a></li>
						</ul>
					</li>
					<li><a href="contactus.php">Contact us</a></li>
				</ul><!-- /.main-menu__list -->

					<div class="main-menu__right mobile-menu1">
						<a href="#" class="mobile-nav__toggler">
							<span></span>
							<span></span>
							<span></span>
						</a>

					</div><!-- /.main-menu__right -->

				</div><!-- /.container-fluid -->
			</nav><!-- /.main-menu -->
		</div><!-- /.header-three -->

		<div class="page-header">
			<div class="page-header__bg" style="background-image: url(assets/images/background/cu1.jpg);"></div>
			<!-- /.page-header__bg -->
				<div class="container">
				<div class="breadcrumb">
					<h2 class="page-header__title">Contact us</h2>
					<p><a href="index.html" style="color:#fff"><u>Home</u></a> / Contact us</p>
				</div>
			</div>
		</div><!-- /.page-header -->

		<section class="contact-one" style="padding:50px 0px">
			<div class="container">
				<div class="row">
					<div class="col-lg-4">
						<div class="contact-one__info">
							<div class="contact-one__item">
								<h3 class="contact-one__item__title">Address</h3><!-- /.contact-one__item__title -->
								<p class="contact-one__item__text">Ardent Technologies Inc.<br>
								6234 Far Hills Avenue<br>Dayton, OH 45459</p>
							</div><!-- /.contact-one__item -->
							<div class="contact-one__item">
								<h3 class="contact-one__item__title">Phone</h3><!-- /.contact-one__item__title -->
								<p class="contact-one__item__text">(937) 312-1345</p>
								<!-- /.contact-one__item__text -->
							</div><!-- /.contact-one__item -->
							<div class="contact-one__item">
								<h3 class="contact-one__item__title">Email</h3><!-- /.contact-one__item__title -->
								<p class="contact-one__item__text"><a href="mailto:info@ardentinc.com">info@ardentinc.com</a></p>
								<!-- /.contact-one__item__text -->
							</div><!-- /.contact-one__item -->


							
						</div><!-- /.contact-one__info -->
					</div><!-- /.col-lg-4 -->

					<div class="col-lg-8">
					
						<form class="contact-one__form" name="contactus" method="POST" action="https://hrinfo.fintinc.in/ardentincmailpage.php">
							<div class="section-title" style="padding-bottom:20px">
								<h2 class="section-title__title">Contact with us</h2><!-- /.section-title__title -->
							</div><!-- /.section-title -->
							<?php if($_GET['msgg']=='1') { echo "<font color='blue'>Your details has been submitted successfully.</font>"; }
					if($_GET['msgg']=='0') { echo "<font color='red'>Your entered details has been incorrect, please check once.</font>"; }?>
							<div class="row ">
								<div class="col-lg-4 col-md-12">
									<input type="text" placeholder="Your name" name="name" required>
								</div><!-- /.col-lg-6 col-md-12 -->
								<div class="col-lg-4 col-md-12">
									<input type="email" placeholder="Email address" name="email" required>
								</div><!-- /.col-lg-6 col-md-12 -->
								<div class="col-lg-4 col-md-12">
									<input type="text" placeholder="Phone" name="phone" required>
								</div><!-- /.col-lg-6 col-md-12 -->
								<div class="col-lg-12 col-md-12">
									<textarea name="message" placeholder="Write message" required></textarea>
								</div><!-- /.col-lg-6 col-md-12 -->
<?php
    $min  = 1;
    $max  = 10;
    $num1 = rand( $min, $max );
    $num2 = rand( $min, $max );
?>
<div class="col-sm-2" style="font-weight:600; text-align:right; padding-top:5px">
                            <label for="quiz"
                                   class="col-form-label">
                                <?php echo $num1 . '+' . $num2; ?> = ?
                            </label>
							</div>
                            <div class="col-sm-9">
                                <input type="hidden"
                                       name="no1"
                                       value="<?php echo $num1; ?>">
                                <input type="hidden"
                                       name="no2"
                                       value="<?php echo $num2; ?>">
                                <input type="text"
                                       name="test" style="width:20%"  autocomplete="off"
                                       id="quiz" required >
                            </div>
                    
								<!-- <div class="col-lg-4 col-md-12">
									<input type="text" name="token" id="token" placeholder="Enter captcha code" style="min-width: 150px;">
								</div> -->

								<!-- <div class="col-lg-4 col-md-12"> -->
									<!-- <img src="./captcha/image.php?12325" alt="CAPTCHA" id="image-captcha">
									<a href="#" id="refresh-captcha" title="refresh"><i class="material-icons align-middle">refresh</i></a> -->
									<!-- <div class="g-recaptcha" 
                data-sitekey="6Lf5FecoAAAAAIqDE1Iyve634vQmD0U094s8vLw0"> 
            </div>  -->
								<!-- </div> -->

								<div class="col-md-12">
									<!-- <button class="thm-btn contact-one__btn" type="submit"><span>send a
											message</span></button> -->
									<input type="submit" class="thm-btn contact-one__btn" name="submit" id="submit" value="send a message">
								</div><!-- /.col-md-12 -->
							</div><!-- /.row -->
						</form>
						<script src='https://www.google.com/recaptcha/api.js'></script>
			
					</div><!-- /.col-lg-8 -->
					
				</div><!-- /.row -->

				<div class="col-lg-12" style="margin-top:20px"><iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3071.7613528248753!2d-84.1583648847668!3d39.655085079460854!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x88408f6e7afc2485%3A0x1806d56ccf8b8fd7!2s6234%20Far%20Hills%20Ave%2C%20Dayton%2C%20OH%2045459!5e0!3m2!1sen!2sus!4v1625225313694!5m2!1sen!2sus" width="100%" height="484" style="border:0;" allowfullscreen="" loading="lazy"></iframe></div>
			</div><!-- /.container -->
		</section>



		<div class="footer-bottom">
			<div class="container">
				<p>&copy; All Copyright <span class="dynamic-year"></span> Ardent Technologies Inc - All rights reserved.</p>
			</div><!-- /.container -->
		</div><!-- /.footer-bottom -->
	</div><!-- /.page-wrapper -->


	<div class="mobile-nav__wrapper">
		<div class="mobile-nav__overlay mobile-nav__toggler"></div>
		<!-- /.mobile-nav__overlay -->
		<div class="mobile-nav__content">
			<a href="#" class="mobile-nav__close mobile-nav__toggler">
				<span></span>
				<span></span>
			</a>

			<div class="logo-box">
				<a href="index.html" aria-label="logo image"><img src="assets/images/logo.png" alt="ardent"></a>
			</div>
			<!-- /.logo-box -->
			<div class="mobile-nav__container"></div>
			<!-- /.mobile-nav__container -->

			<ul class="mobile-nav__contact list-unstyled">
				<li>
					<i class="fa fa-phone"></i>
					<a href="tel:(937) 312-1345">(937) 312-1345</a>
				</li>
				<li>
					<i class="fa fa-envelope"></i>
					<a href="mailto:info@ardentinc.com">info@ardentinc.com</a>
				</li>
				<li>
					<i class="fa fa-map-marker-alt"></i>
					6234 Far Hills Avenue, Dayton, OH 45459
				</li>
			</ul><!-- /.mobile-nav__contact -->




		</div>
		<!-- /.mobile-nav__content -->
	</div>
	<!-- /.mobile-nav__wrapper -->


	<a href="#" data-target="html" class="scroll-to-target scroll-to-top"><i class="fa fa-angle-up"></i></a>

	<!-- plugins js -->
	<script src="assets/vendors/jquery/jquery-3.6.0.min.js"></script>
	<script src="assets/vendors/bootstrap/js/bootstrap.bundle.min.js"></script>
	<script src="assets/vendors/jquery-validation/jquery.validate.min.js"></script>
	<script src="assets/vendors/owl-carousel/owl.carousel.min.js"></script>
	<script src="assets/vendors/wow/wow.js"></script>
	<script src="assets/vendors/jarallax/jarallax.min.js"></script>
	<script src="assets/vendors/jquery-ajaxchimp/jquery.ajaxchimp.min.js"></script>
	<script src="assets/vendors/lettering-js/jquery.lettering.js"></script>
	<script src="assets/vendors/jquery-appear/jquery.appear.min.js"></script>
	<script src="assets/vendors/youtube-popup/youtube-popup.jquery.js"></script>
	<script src="assets/vendors/jquery-nice-select/js/jquery.nice-select.min.js"></script>
	<!-- template js -->
	<script src="assets/js/main-sc.js"></script>

</body>
</html>