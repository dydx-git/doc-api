<div class="container" style="padding-top: 0%">
  <div class="row col s12 center-align white-text">
    {% if week_performance | length
    < 4 %}
       {% if week_performance
       < 0 %}
    <p>We received {{ week_performance | abs }} less designs than the previous week 😢
    </p>
    {% else %}
    <p>We received {{ week_performance }} more designs than the previous week 😄
    </p>
    {% endif %}
    {% else %}
    <p>{{ week_performance }}
    </p>
    {% endif %}

    {% if emails_sent %}
      <p>Reminder email(s) were sent to {{ emails_sent }} people.</p>
    {% endif %}
  </div>
  <section class="section section-daily-stats center">
    <div class="row">
      <div class="col l4">
        <div class="card-panel #212121 grey darken-4 white-text center">
          <i class="material-icons medium">date_range
          </i>
          <h5>Average Jobs in a Week
          </h5>
          <h3 class="count">{{ avg_weekly_jobs }}
          </h3>
        </div>
      </div>
      <div class="col l4">
        <div class="card-panel #212121 grey darken-4 white-text center">
          <i class="material-icons medium">monetization_on
          </i>
          <h5>Average Price for One Job
          </h5>
          <h3 class="count">${{ avg_job_price }}
          </h3>
        </div>
      </div>
      <div class="col l4">
        <div class="card-panel #212121 grey darken-4 white-text center">
          <i class="material-icons medium">assignment
          </i>
          <h5>Total Jobs Received Today
          </h5>
          <h3 class="count">{{ jobs_today }}
          </h3>
        </div>
      </div>
    </div>
  </section>
  <div class="row">
    <div class="col s4">
      <ul class="collection with-header #212121 grey darken-4 white-text" style="border: none">
        <li class="collection-header #212121 grey darken-4 white-text" style="border: none">
          <h5>New/Returning Clients
            <span class="new badge">
            </span>
          </h5>
        </li>
        {% for employee in employees %}
        <li class="collection-item transparent white-text" style="border: none">
          <strong>{{ employee.name }}
          </strong>
          <ol style="list-style-type: circle;">
            {% for key, value in clients_joining %}
              {% if employee.name == value.rep %}
                <li>{{ key }}</li>
              {% endif %}
            {% endfor %}
          </ol>
        </li>
        {% endfor %}
      </ul>
    </div>
    <div class="col s4">
      <ul class="collection with-header #212121 grey darken-4 white-text" style="border: none">
        <li class="collection-header #212121 grey darken-4 white-text" style="border: none">
          <h5>Clients Taking Off
            <span class="badge">❌
            </span>
          </h5>
        </li>
        {% for employee in employees %}
        <li class="collection-item transparent white-text" style="border: none">
          <strong>{{ employee.name }}
          </strong>
          <ol style="list-style-type: circle;">
            {% for key, value in clients_leaving %}
              {% if employee.name == value.rep %}
                <li>
                  {{ key }}
                  <a href="#!" class="secondary-content frequencyDisplayer" id="{{ loop.index }}" onclick="changeFrequency(this)">{{ value.frequency }}</a>
                  <span class="secondary-content clientID" id="{{ 'client'~loop.index }}">{{ value.id }}</span>
                </li>
              {% endif %}
            {% endfor %}
          </ol>
        </li>
        {% endfor %}
      </ul>
    </div>
    <div class="col s4">
      <ul class="collection with-header #212121 grey darken-4 white-text" style="border: none">
        <li class="collection-header #212121 grey darken-4 white-text" style="border: none">
          <h5>Clients w/ Slower Business</h5>
        </li>
        {% for key, value in slower_now %}
          {% set clientSelector = loop.index + 100 %}
          <li class="collection-item transparent white-text" style="border: none">{{ key }}
            <span class="new badge red" data-badge-caption="🔻">{{ value.value|round  }}%</span>
            <a href="" class="secondary-content frequencyDisplayer" id={{ clientSelector }} onclick="changeFrequency(this); return false">{{ value.frequency }}</a>
            <span class="secondary-content clientID" id="{{ 'client'~clientSelector }}">{{ value.id }}</span>
          </li>
        {% endfor %}
      </ul>
    </div>
  </div>
  <div class="row">
    <div class="col s4">
      <div class="card-panel #212121 grey darken-4">
        <div id="current_sales" style="height: 370px">
        </div>
      </div>
    </div>
    <div class="col s8">
      <div class="card-panel #212121 grey darken-4">
        <div id="sales_performance" style="height: 370px">
        </div>
      </div>
    </div>
  </div>
  <div class="row">
    <div class="col s12">
      <div class="card-panel #212121 grey darken-4">
        <div id="monthly_revenue" style="height: 370px">
        </div>
      </div>
    </div>
  </div>
  <div class="row">
    <div class="col s4">
      <div class="card-panel #212121 grey darken-4">
        <div id="last_revenue" style="height: 370px">
        </div>
      </div>
    </div>
    <div class="col s4">
      <div class="card-panel #212121 grey darken-4">
        <div id="vendor_jobs" style="height: 370px">
        </div>
      </div>
    </div>
    <div class="col s4">
      <div class="card-panel #212121 grey darken-4">
        <div id="frequent_clients" style="height: 370px">
        </div>
      </div>
    </div>
  </div>
  <script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'>
  </script>
  <script src="https://canvasjs.com/assets/script/canvasjs.min.js">
  </script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js">
  </script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js">
  </script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/js/select2.min.js">
  </script>
  <script  src="/doc/js/statistics.js">
  </script>
  <script src="/doc/js/script.js">
  </script>
  <script type="text/javascript">
  </script>
  </body>
