<div class="container">
	<div class="row">
		<div id="monthly_revenue" style="width: 105%; height: 370px; display: inline-block;"></div><br/><br/>
		<div class="row">
			<div class="col m4">
		    <div class="card transparent white-text">
		      <div class="card-content">
		      	<span class="card-title">Average Jobs in a Week </span>
		        <h3>📊 {{ avg_weekly_jobs }}</h3>
		      </div>
		    </div>
		  </div>
		  <div class="col m4">
		    <div class="card transparent white-text">
		      <div class="card-content">
		      	<span class="card-title">Average Price for One Job</span>
		        <h3>💵 ${{ avg_job_price }}</h3>
		      </div>
		    </div>
		  </div>
		  <div class="col m4">
		    <div class="card transparent white-text" style="padding-bottom: 5%">
		      <div class="card-content">
		      	<span class="card-title">Weekly Performance Statement</span>
		        {% if week_performance | length < 4 %}
		        	{% if week_performance < 0 %}
		        		<p>We received {{ week_performance | abs }} less designs than the previous week 📈</p>
		        	{% else %}
		        		<p>We received {{ week_performance }} more designs than the previous week 📉</p>
		        	{% endif %}

		        {% else %}
		        	<p>{{ week_performance }}</p>
		        {% endif %}
		      </div>
		    </div>
		  </div>
		</div>
		<div id="last_revenue" style="width: 35%; height: 370px; display: inline-block;"></div>
	    <div id="sales_performance" style="width: 64%; height: 370px; display: inline-block;"></div>
		<div class="row" style="margin-top: 4%">
			<div class="col m4">
				<ul class="collection with-header">
		          <li class="collection-header transparent white-text" style="border-color: black">
		          		<h5>New/Returning Clients 🎉</h5>
		          </li>
		          {% for key, value in clients_joining %}
		        	<li class="collection-item transparent white-text" style="border-color: black">{{ key }}</li>
		          {% endfor %}
			    </ul>
		    </div>
		  <div class="col m4">
				<ul class="collection with-header">
		          <li class="collection-header transparent white-text" style="border-color: black">
		          	<h5>Clients Taking Off 🚀</h5>
		          </li>
		          {% for key, value in clients_leaving %}
		        	<li class="collection-item transparent white-text" style="border-color: black">{{ key }}</li>
		          {% endfor %}
			    </ul>
		  </div>
		  <div class="col m4">
				<ul class="collection with-header">
		          <li class="collection-header transparent white-text" style="border-color: black">
		          	<h5>Clients w/ Slower Business 🐌</h5>
		          </li>
		          {% for key, value in slower_now %}
		        	<li class="collection-item transparent white-text" style="border-color: black">{{ key }}</li>
		          {% endfor %}
			    </ul>
		  </div>
		</div>
		  
	    <div id="current_sales" style="width: 30%; height: 370px; display: inline-block"></div>
	    <div id="vendor_jobs" style="width: 25%; height: 370px; display: inline-block; margin-left: 2%"></div>
	    <div id="frequent_clients" style="width: 38%; height: 370px; display: inline-block; margin-left: 1%"></div>
	</div>
</div>
<script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
<script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/js/select2.min.js"></script>
<script  src="/doc/js/statistics.js"></script>
<script src="/doc/js/script.js"></script>
</body>
</html>
