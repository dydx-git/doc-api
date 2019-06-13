<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Invoice #{{ result }}
  </title>
</head>
<body>
  <link href="/../doc/css/invoice/itec.css" rel="stylesheet"><!-- Header -->
  <table align="center" bgcolor="#E1E1E1" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="100%">
    <tr>
      <td height="20"></td>
    </tr>
    <tr>
      <td>
        <table align="center" bgcolor="#FFFFFF" border="0" cellpadding="0" cellspacing="0" class="fullTable" style="border-radius: 10px 10px 0 0;" width="600">
          <tr class="hiddenMobile">
            <td height="40"></td>
          </tr>
          <tr class="visibleMobile">
            <td height="30"></td>
          </tr>
          <tr>
            <td>
              <table align="center" border="0" cellpadding="0" cellspacing="0" class="fullPadding" width="480">
                <tbody>
                  <tr>
                    <td>
                      <table align="left" border="0" cellpadding="0" cellspacing="0" class="col" width="220">
                        <tbody>
                          <tr>
                            <td align="left">{% if client.companyid == 1 %} <img alt="logo" border="0" height="52" src="http://itecdesigns.com/images/logo.png" width="220"> {% elseif client.companyid == 3 %} <img alt="logo" border="0" src="/doc/img/tt.png"> {% endif %}</td>
                          </tr>
                          <tr class="hiddenMobile">
                            <td height="40"></td>
                          </tr>
                          <tr class="visibleMobile">
                            <td height="20"></td>
                          </tr>
                          <tr>
                            <td style="font-size: 14px; color: #5b5b5b; font-family: 'Open Sans', sans-serif; line-height: 18px; vertical-align: top; text-align: left;">Hello <strong>{{ client.name }}</strong>,<br>
                            Thank you for using us for your outsourcing needs.</td>
                          </tr>
                        </tbody>
                      </table>
                      <table align="right" border="0" cellpadding="0" cellspacing="0" class="col" width="220">
                        <tbody>
                          <tr class="visibleMobile">
                            <td height="20"></td>
                          </tr>
                          <tr>
                            <td height="5"></td>
                          </tr>
                          <tr>
                            <td style="font-size: 21px; color: #ff0000; font-family: 'Open Sans', sans-serif; text-align: right;">Invoice #{{ result }}</td>
                          </tr>
                          <tr>
                            <td></td>
                          </tr>
                          <tr class="hiddenMobile">
                            <td height="50"></td>
                          </tr>
                          <tr class="visibleMobile">
                            <td height="20"></td>
                          </tr>
                          <tr>
                            <td style="font-size: 14px; color: #5b5b5b; font-family: 'Open Sans', sans-serif; line-height: 20px; vertical-align: top; text-align: right;"><span>Invoice for the month of<br></span> <strong><span>{{ now | date('F Y') }}</span></strong></td>
                          </tr>
                        </tbody>
                      </table>
                    </td>
                  </tr>
                </tbody>
              </table>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table><!-- /Header -->
  <!-- Order Details -->
  <table align="center" bgcolor="#E1E1E1" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="100%">
    <tbody>
      <tr>
        <td>
          <table align="center" bgcolor="#FFFFFF" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="600">
            <tbody>
              <tr>
                <td></td>
              </tr>
              <tr class="hiddenMobile">
                <td height="60"></td>
              </tr>
              <tr class="visibleMobile">
                <td height="40"></td>
              </tr>
              <tr>
                <td>
                  <table align="center" border="0" cellpadding="0" cellspacing="0" class="fullPadding" width="480">
                    <thead>
                      <tr>
                        <th align="left">Serial No.</th>
                        <th align="left">Order Name</th>
                        <th align="center">Date</th>
                        <th align="right">Price</th>
                      </tr>
                      <tr>
                        <td colspan="4" height="1" style="background: #bebebe;"></td>
                      </tr>
                      <tr>
                        <td colspan="4" height="10"></td>
                      </tr>
                    </thead>
                    <tbody>
                      {% if designs.0 is defined %}
                        {% for design in designs %}
                        <tr class="item">
                          <td class="article" style="color: #ff0000">{{ loop.index }}</td>
                          <td>{{ design.name }}</td>
                          <td align="center">{{ design.date | date('dS F') }}</td>
                          <td align="right" style="color: #1e2b33">${{ design.price }}</td>
                        </tr>
                        <tr>
                          <td colspan="4" height="1" style="border-bottom:1px solid #e4e4e4"></td>
                        </tr>
                        {% endfor %}
                      {% else %}
                        <tr class="item">
                            <td class="id num">1</td>
                            <td class="desc">{{ designs.name }}</td>
                            <td>{{ designs.date | date('dS F') }}</td>
                            <td class="amt">${{ designs.price }}</td>
                        </tr>
                      {% endif %}
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td height="20"></td>
              </tr>
            </tbody>
          </table>
        </td>
      </tr>
    </tbody>
  </table><!-- /Order Details -->
  <!-- Total -->
  <table align="center" bgcolor="#E1E1E1" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="100%">
    <tbody>
      <tr>
        <td>
          <table align="center" bgcolor="#FFFFFF" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="600">
            <tbody>
              <tr>
                <td>
                  <!-- Table Total -->
                  {% if client.paym != 'Check' %} {% if client.paym == 'Transaction' %} {% set percent = 3.2 %} {% elseif client.paym == 'PayPal' %} {% set percent = 2.9 %} {% elseif client.paym == 'Credit Card' %} {% set percent = 2.39 %} {% endif %} {% endif %}
                  <table align="center" border="0" cellpadding="0" cellspacing="0" class="fullPadding" width="480">
                    <tbody>
                      <tr class="item detail">
                        <td>Subtotal</td>
                        <td class="item detail" width="80">${{ amount }}</td>
                      </tr>
                      <tr class="item detail">
                        <td>{{ client.paym }} Charges ({{ percent }}%)</td>
                        <td>${{ "%.2f"|format(charges) }}</td>
                      </tr>
                      <tr class="item detail">
                        <td style="color: #000;"><strong>Grand Total</strong></td>
                        <td style="color: #000"><strong>${{ "%.2f" | format(amount + charges) }}</strong></td>
                      </tr>
                    </tbody>
                  </table><!-- /Table Total -->
                </td>
              </tr>
            </tbody>
          </table>
        </td>
      </tr>
    </tbody>
  </table><!-- /Total -->
  <!-- Information -->
  <table align="center" bgcolor="#E1E1E1" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="100%">
    <tbody>
      <tr>
        <td>
          <table align="center" bgcolor="#FFFFFF" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="600">
            <tbody>
              <tr>
                <td></td>
              </tr>
              <tr class="hiddenMobile">
                <td height="60"></td>
              </tr>
              <tr class="visibleMobile">
                <td height="40"></td>
              </tr>
              <tr>
                <td>
                  <table align="center" border="0" cellpadding="0" cellspacing="0" class="fullPadding" width="480">
                    <tbody>
                      <tr>
                        <td>
                          <table align="left" border="0" cellpadding="0" cellspacing="0" class="col" width="220">
                            <tbody>
                              <tr class="heading">
                                <td><strong>BILLING INFORMATION</strong></td>
                              </tr>
                              <tr>
                                <td height="10" width="100%"></td>
                              </tr>
                              <tr class="headingitem">
                                <td>{{ client.name }}
                                <br>
                                {{ client.address }}
                                <br>
                                United States<br>
                                Phone: {{ client.phone }}
                                </td>
                              </tr>
                            </tbody>
                          </table>
                          <table align="right" border="0" cellpadding="0" cellspacing="0" class="col" width="220">
                            <tbody>
                              <tr class="visibleMobile">
                                <td height="20"></td>
                              </tr>
                              <tr class="heading">
                                <td><strong>PAYMENT METHOD</strong></td>
                              </tr>
                              <tr>
                                <td height="10" width="100%"></td>
                              </tr>
                              <tr class="headingitem">
                                <td>
                                  {{ (client.paym == 'Transaction') ? 'Not Available' : client.paym ~ ' Charges'}}
                                </td>
                              </tr>
                            </tbody>
                          </table>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <table align="center" border="0" cellpadding="0" cellspacing="0" class="fullPadding" width="480">
                    <tbody>
                      <tr>
                        <td>
                          <table align="left" border="0" cellpadding="0" cellspacing="0" class="col" width="220">
                            <tbody>
                              <tr class="hiddenMobile">
                                <td height="35"></td>
                              </tr>
                              <tr class="visibleMobile">
                                <td height="20"></td>
                              </tr>
                              <tr class="heading">
                                <td><strong>OUR INFORMATION</strong></td>
                              </tr>
                              <tr>
                                <td height="10" width="100%"></td>
                              </tr>
                              <tr class="headingitem">
                                <td>
                                  {% if client.companyid == 1 %}
                                    iTec Designs<br>
                                    PO Box 721<br>
                                    Stone Mountain, GA<br>
                                    30086, United States<br>
                                    T: 347-472-0066 
                                  {% elseif client.companyid == 3%}
                                    Thread Tapes<br>
                                    PO Box 721<br>
                                    Stone Mountain, GA<br>
                                    30086, United States<br>
                                    T: 404-382-0651
                                  {% endif %}
                                  </td>
                              </tr>
                            </tbody>
                          </table>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr class="hiddenMobile">
                <td height="60"></td>
              </tr>
              <tr class="visibleMobile">
                <td height="30"></td>
              </tr>
            </tbody>
          </table>
        </td>
      </tr>
    </tbody>
  </table><!-- /Information -->
  <table align="center" bgcolor="#E1E1E1" border="0" cellpadding="0" cellspacing="0" class="fullTable" width="100%">
    <tr>
      <td>
        <table align="center" bgcolor="#FFFFFF" border="0" cellpadding="0" cellspacing="0" class="fullTable" style="border-radius: 0 0 10px 10px;" width="600">
          <tr>
            <td>
              <table align="center" border="0" cellpadding="0" cellspacing="0" class="fullPadding" width="480">
                <tbody>
                  <tr>
                    <td style="font-size: 14px; color: #5b5b5b; font-family: 'Open Sans', sans-serif; line-height: 18px; vertical-align: top; text-align: left;">Have a nice day.</td>
                  </tr>
                </tbody>
              </table>
            </td>
          </tr>
          <tr class="spacer">
            <td height="50"></td>
          </tr>
        </table>
      </td>
    </tr>
    <tr>
      <td height="20"></td>
    </tr>
  </table>
</body>
</html>