<?php include_once 'templates/nav.html.php'?>
  <div class="row container">
    <div class="col s5 offset-s4 form">
      <div class="card-panel #212121 grey darken-4 z-depth-4">
        <h3 class="brand-logo white-text text-darken-3">Login</h3>
        <p class="brand-logo grey-text darken-1">Please enter your credentials to login</p>
        <form action="/doc/index.php" method="POST">
          <div class="row">
            <div class="input-field col s12">
              <input name="username" type="text" placeholder="Enter your username" class="validate">
              <input name="password" type="password" placeholder="Enter password" class="validate">
            </div>
          </div>
          <div class="row">
            <div class="col m6">
              <button type="submit" class="waves-effect waves-light btn"> Enter
            </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
  <script src="https://code.jquery.com/jquery-3.0.0.min.js" integrity="sha256-JmvOoLtYsmqlsWxa7mDSLMwa6dZ9rrIdtrrVYRnDRH0=" crossorigin="anonymous"></script>
  <script src="js/script.js"></script>
</body>