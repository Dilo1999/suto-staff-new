<?php
session_start();
ob_start();
error_reporting(E_ALL);

if (isset($_GET['id'])) {
    $id = strip_tags($_GET['id']);
    $type = strip_tags($_GET['type']);
    define('direct', 'true');

    if (!isset($_SESSION['staff_id'])) {
        header("location: login.php");
        exit();
    }
    include 'config.php';

    if ($type == "availableproduct") {
        $term = $_GET['term'];
        echo $term;

        $productQuery = "SELECT * FROM products WHERE status=:status AND frame_no LIKE '%" . $term . "%' OR engine_no LIKE '%" . $term . "%' OR name LIKE '%" . $term . "%'";
        $productSql = $db->prepare($productQuery);
        $productSql->execute(array(':status' => 'available'));
        $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($productRows as $productRows) {
            echo "<tr>";

            $agentQuery = "SELECT * FROM locations WHERE id='" . $productRows['agent_id'] . "' LIMIT 1";
            $locationsql = $db->prepare($agentQuery);
            $locationsql->execute();
            $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($agentRows as $agentRows) {
                echo "<td>" . $agentRows['name'] . "</td>";
            }

            echo "<td>" . $productRows['name'] . "</td>";
            echo "<td>" . $productRows['color'] . "</td>";
            echo "<td>" . $productRows['engine_no'] . "</td>";
            echo "<td>" . number_format($productRows['sale_price'], 2) . "</td>";
            echo "<td>" . number_format($productRows['max_discount'], 2) . "</td>";
            echo "<td>" . number_format($productRows['min_advance'], 2) . "</td>";

            $memberQuery = "SELECT * FROM members WHERE product=:product AND status!=:status";
            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute(array(
                ':product' => $productRows['id'],
                ':status' => 'refunded',
            ));
            $memberCount = $memberSql->rowCount();

            if ($memberCount > 0) {
                $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

                foreach ($memberRows as $memberRows) {
                    $staffQuery = "SELECT * FROM sales_staff WHERE id='" . $memberRows['registered_by'] . "'";
                    $staffSql = $db->prepare($staffQuery);
                    $staffSql->execute();
                    $staffCount = $staffSql->rowCount();
                    if ($staffCount > 0) {

                        $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($staffRows as $staffRows) {
                            echo "<td><span class='radius primary label' style='color:white'>Booked for " . $memberRows['fullname'] . " - " . $memberRows['id_no'] . " - " . $memberRows['contact_no'] . " on " . date('M d Y', strtotime($memberRows['date'])) . " by " . $staffRows['fullname'] . "</span></td>";
                        }
                    } else {
                        echo "<td><span class='radius primary label' style='color:white'>Booked for " . $memberRows['fullname'] . " - " . $memberRows['id_no'] . " - " . $memberRows['contact_no'] . " on " . date('M d Y', strtotime($memberRows['date'])) . "</span></td>";
                    }
                }
            } else {
                echo "<td><span class='radius success label' style='color:white'>Available</span></td>";
            }

            if ($productRows['conditions'] == 'new') {
                echo "<td><span class='radius success label'>NEW</span></td>";
            } else if ($productRows['conditions'] == 'used') {
                echo "<td><span class='radius warning label'>USED</span></td>";
            } else if ($productRows['conditions'] == 'unknown') {
                echo "<td><span class='radius alert label'>Unknown</span></td>";
            } else {
                echo "<td><span class='radius alert label'>DAMAGED</span></td>";
            }
            echo "<td>" . $productRows['remarks'] . "</td>";

            if ($memberCount > 0) {
                echo "<td></td>";
            } else {
                echo "<td>
				<a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . "normal-cash-sales/" . $productRows['id'] . "'>Cash Sale</a>
				<a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . "normal-ijara-sales/" . $productRows['id'] . "'>Installment</a>
				</td>";
            }
            echo "</tr>";
        }
    }
    if ($type == "managedispatches") {
        $term = $_GET['term'];

        $dispatchQuery = "Select mem.booked_date, pro.name, pro.engine_no, pro.color, mem.id_no, mem.fullname, mem.contact_no, pro.registration_number, mem.type, mem.staff_referral, mem.agent_id, mem.remarks FROM members as mem JOIN products as pro on mem.product = pro.id
		WHERE mem.delivered = 'no' AND mem.status = 'booked' AND
		engine_no  LIKE '%" . $term . "%' OR frame_no LIKE '%" . $term . "%' OR name LIKE '%" . $term . "%' OR fullname LIKE '%" . $term . "%' OR id_no LIKE '%" . $term . "%' OR contact_no LIKE '%" . $term . "%'
		ORDER BY mem.booked_date;";
        $dispatchSql = $db->prepare($dispatchQuery);
        $dispatchSql->execute();
        $dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($dispatchRows as $dispatchRows) {
            echo "<tr>";
            $agentQuery = "SELECT * FROM locations WHERE id='" . $dispatchRows['agent_id'] . "' LIMIT 1";
            $locationsql = $db->prepare($agentQuery);
            $locationsql->execute();
            $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($agentRows as $agentRows) {
                echo "<td>" . $agentRows['name'] . "</td>";
            }
            echo "<td>" . $dispatchRows['booked_date'] . "</td>";
            echo "<td>" . $dispatchRows['type'] . "</td>";
            echo "<td>" . $dispatchRows['name'] . "</td>";
            echo "<td>" . $dispatchRows['engine_no'] . "</td>";
            echo "<td>" . $dispatchRows['color'] . "</td>";
            echo "<td>{$dispatchRows['fullname']} - {$dispatchRows['id_no']} - {$dispatchRows['contact_no']}</td>";
            echo "<td>" . $dispatchRows['registration_number'] . "</td>";
            echo "<td>" . $dispatchRows['remarks'] . "</td>";
            echo "</tr>";
        }
    }
    if ($type == "extensive-search") {
        $term = $_GET['term'];
        $sql = "SELECT * FROM products WHERE frame_no LIKE '%" . $term . "%' OR engine_no LIKE '%" . $term . "%' OR name LIKE '%" . $term . "%'";
        $q = $db->prepare($sql);
        $q->execute();
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            echo "<tr>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['engine_no'] . "</td>";
            echo "<td>" . $row['frame_no'] . "</td>";
            echo "<td>" . $row['color'] . "</td>";

            if ($row['status'] == "1") {

                $sql2 = "SELECT * from installments WHERE product_id='" . $row['id'] . "' LIMIT 1";
                $qq = $db->prepare($sql2);
                $qq->execute();
                $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
                foreach ($row1 as $row1) {
                    echo "<td><a class='button payments highlight tiny' href='" . $siteurl . "customer/" . $row1['user'] . "'>view customer</a>";
                }
            } else if ($row['status'] == "2") {
                echo "<td><a class='payments button alert tiny' href='" . $siteurl . "customer/" . $row['user'] . "'>view customer</a>";
            } else {

                $sql2 = "SELECT * FROM members WHERE product='" . $row['id'] . "' LIMIT 1";
                $qq = $db->prepare($sql2);
                $qq->execute();
                $rowCount = $qq->rowCount();
                if ($rowCount == 1) {
                    echo "<td><span class='label alert radius'>Booked</span>";
                } else {
                    echo "<td><span class='radius success label'>Available</span></td>";
                }
            }
            echo "<td><a class='tiny button'>Edit</a> ";
            echo "<a class='tiny button info'>Delete</a></td>";
            echo "</tr>";
        }
    }
    if ($type == "delete-customer-full") {
        $customertype = $_GET['customer_type'];
        if ($customertype == "installment") {
            $installment_id = "";
            $product = "";

            try {

                $sql = "SELECT * FROM installments WHERE user=:user LIMIT 1";
                $q = $db->prepare($sql);
                $q->execute(array(':user' => $_GET['id']));
                $rowCount = $q->rowCount();
                if ($rowCount == 0) {
                    echo "Sory";
                    die();
                }

                $rows = $q->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $installment_id = $row['id'];
                    $product = $row['product_id'];
                }

                $sql = "DELETE FROM installments WHERE id=:installment";
                $q = $db->prepare($sql);
                $q->execute(array(':installment' => $installment_id));
                $sql = "DELETE from payments WHERE installment_id=:installment LIMIT 1";
                $q = $db->prepare($sql);
                $q->execute(array(':installment' => $installment_id));

                $sql = "DELETE FROM members WHERE id=:id";
                $q = $db->prepare($sql);
                $q->execute(array(':id' => $_GET['id']));

                $sql = "UPDATE products SET status='0', booked='', user='' WHERE id=:product";
                $q = $db->prepare($sql);
                $q->execute(array(':product' => $product));

                $sql = "DELETE FROM payment_logs WHERE user=:user";
                $q = $db->prepare($sql);
                $q->execute(array(':user' => $_GET['id']));

                $sql = "DELETE FROM agreements WHERE user=:user";
                $q = $db->prepare($sql);
                $q->execute(array(':user' => $_GET['id']));

                $sql = "DELETE FROM attachements WHERE user_id=:user";
                $q = $db->prepare($sql);
                $q->execute(array(':user' => $_GET['id']));
            } catch (PDOException $e) {
                echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
            }

            echo "<div class='alert-box success'>customer & related info cleared</div>";
            echo "<div class='alert-box success'>Installment removed</div>";
            echo "<div class='alert-box success'>product released</div>";
            echo "<div class='alert-box success'>Payment History Cleared</div>";
            echo "<div class='alert-box success'>Agreements Deleted</div>";
            echo "<div class='alert-box success'>Attachments Deleted</div>";
            echo "<div class='alert-box success'>Due Payment Logs Deleted</div>";
        }

        if ($customertype == "cash") {
            try {
                $sql = "SELECT * FROM members WHERE id=:id LIMIT 1";
                $q = $db->prepare($sql);
                $q->execute(array(':id' => $_GET['id']));
                $rows = $q->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $product = $row['product'];
                    $sql = "DELETE FROM members WHERE id=:id";
                    $q = $db->prepare($sql);
                    $q->execute(array(':id' => $_GET['id']));

                    if (empty($row['product'])) {
                        $sql = "UPDATE products SET status='0', booked='', user='' WHERE user=:product";
                        $q = $db->prepare($sql);
                        $q->execute(array(':product' => $row['id']));
                    } else {
                        $sql = "UPDATE products SET status='0', booked='', user='' WHERE id=:product";
                        $q = $db->prepare($sql);
                        $q->execute(array(':product' => $product));
                    }

                    $sql = "DELETE from payments WHERE user=:installment LIMIT 1";
                    $q = $db->prepare($sql);
                    $q->execute(array(':installment' => $row['id']));

                    $sql = "DELETE FROM payment_logs WHERE user=:user";
                    $q = $db->prepare($sql);
                    $q->execute(array(':user' => $_GET['id']));

                    $sql = "DELETE FROM agreements WHERE user=:user";
                    $q = $db->prepare($sql);
                    $q->execute(array(':user' => $_GET['id']));

                    $sql = "DELETE FROM attachements WHERE user_id=:user";
                    $q = $db->prepare($sql);
                    $q->execute(array(':user' => $_GET['id']));
                }
            } catch (PDOException $e) {
                echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
            }

            echo "<div class='alert-box'>Cash Customer</div>";
            echo "<div class='alert-box success'>Customer Removed</div>";
            echo "<div class='alert-box success'>Payment Logs Cleared</div>";
            echo "<div class='alert-box success'>Product Release</div>";
        }
    }

    if ($type == "getcustomerproduct") {

        echo "<div class='large-12 columns'>";
        $customertype = $_GET['customer_type'];
        $product == "";

        if ($customertype == "cash") {
            $sql = "SELECT * FROM payments WHERE user=:user LIMIT 1";
            $q = $db->prepare($sql);
            $q->execute(array(':user' => $_GET['id']));
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $product = $row['product'];
            }
        } else {
            $sql = "SELECT * FROM installments WHERE user=:user LIMIT 1";
            $q = $db->prepare($sql);
            $q->execute(array(':user' => $_GET['id']));
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $product = $row['product_id'];
            }
        }

        $sql = "SELECT * FROM products WHERE id=:product LIMIT 1";
        $q = $db->prepare($sql);
        $q->execute(array(':product' => $product));
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            echo "<h3>" . $row['name'] . "</h3>";
            echo $row['id'];
            echo "<div class='alert-box info'>Engine Number: " . $row['engine_no'] . "</div>";
            echo "<div class='alert-box warning'>Color: " . $row['color'] . "</div>";
            echo "<div class='alert-box success'>Cash Price: " . $row['sale_price'] . "</div>";
            echo "<h3>Change to</h3>";
        }
        //echo $product;
        echo "<input type='hidden' id='beforeproduct' value='" . $product . "'>";
        echo "<input type='text' id='customer_type' value='" . $_GET['customer_type'] . "'>";
        echo "<select name='product' id='newproduct'>
				<option value=''>Select</option>";
        $sql = "SELECT * FROM products  ORDER by name,color ASC";
        $q = $db->prepare($sql);
        $q->execute();
        $row = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($row as $row) {
            echo "<option value='" . $row['id'] . "'>" . $row['name'] . "" . $row['engine_no'] . "/ " . $row['color'] . "</option>";
        }
        echo "</select>";
        echo "<a href='javascript:productchange();' id='productchange' class='small button info'>Change Product</a>";
        echo "</div>";
    }
    if ($type == "updatecustomer") {
        try {

            $sql = "UPDATE members SET fullname=:name, id_no=:id_no, contact_no=:contact_no, island=:location, guarantor_name=:guarantor_name, guarantor_contact=:guarantor_contact, guarantor_id=:guarantor_id WHERE id=:id LIMIT 1";
            $q = $db->prepare($sql);
            $q->execute(array(
                ':name' => $_GET['customer_name'],
                ':id_no' => $_GET['customer_id'],
                ':contact_no' => $_GET['customer_contact'],
                ':location' => $_GET['customer_location'],
                ':guarantor_name' => $_GET['guarantor_name'],
                ':guarantor_contact' => $_GET['guarantor_contact'],
                ':guarantor_id' => $_GET['guarantor_id'],
                ':id' => $_GET['id'],
            ));
        } catch (PDOException $e) {
            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
        echo "<div class='alert-box success'>Customer Updated, Now You can close this window</div>";
    }
    if ($type == "edit-customer") {
        $sql = "SELECT * FROM members WHERE id=:id LIMIT 1";
        $q = $db->prepare($sql);
        $q->execute(array(':id' => $_GET['id']));
        $rowCount = $q->rowCount();

        if ($rowCount == 1) {
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                echo "<div class='large-12 columns' id='customerResult'>";
                echo "<h3>" . $row['fullname'] . "<h3>";
                echo "<input type='hidden' id='customerint' value='" . $row['id'] . "'>";
                echo "<div class='large-6 columns'>";
                echo "<label>Full Name:</label>";
                echo "<input type='text' id='customer_name' value='" . $row['fullname'] . "'>";
                echo "</div>";
                echo "<div class='large-6 columns'>";
                echo "<label>Id card:</label>";
                echo "<input type='text' id='customer_id' value='" . $row['id_no'] . "'>";
                echo "</div>";
                echo "<div class='large-6 columns'>";
                echo "<label>Contact Number</label>";
                echo "<input type='text' id='customer_contact' value='" . $row['contact_no'] . "'>";
                echo "</div>";

                echo "<div class='large-6 columns'>";
                echo "<label>Customer Location</label>";
                echo "<input type='text' id='customer_location' value='" . $row['island'] . "'>";
                echo "</div>";

                echo "<hr>";
                echo "<h3>Guarantor Info</h3>";

                echo "<div class='large-6 columns'>";
                echo "<label>Guarantor Name:</label>";
                echo "<input type='text' id='guarantor_name' value='" . $row['guarantor_name'] . "'>";
                echo "</div>";

                echo "<div class='large-6 columns'>";
                echo "<label>Guarantor Id Card:</label>";
                echo "<input type='text' id='guarantor_id' value='" . $row['guarantor_id'] . "'>";
                echo "</div>";

                echo "<div class='large-12 columns'>";
                echo "<label>Guarantor Contact</label>";
                echo "<input type='text' id='guarantor_contact' value='" . $row['guarantor_contact'] . "'>";
                echo "</div>";

                echo "<a href='javascript:updateCustomer();' class='small button info'>Update</a>";
                echo "</div>";
            }
        }
    }
    if ($type == "release") {

        $sql = "SELECT * FROM members WHERE id=:id LIMIT 1";
        $q = $db->prepare($sql);
        $q->execute(array(':id' => $_GET['id']));
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $query = "UPDATE products SET status='0', booked='' WHERE id='" . $row['product'] . "' LIMIT 1";
            $qq = $db->prepare($query);
            $qq->execute();
            echo "<div class='alert-box success large-12 columns'>Product Released</div>";

            $query = "DELETE FROM members WHERE id='" . $row['id'] . "' LIMIT 1";
            $qq = $db->prepare($query);
            $qq->execute();
            echo "<div class='large-12 columns alert-box alert'>Customer Removed</div>";
        }
    }
    if ($type == "payment-log") {

        $sql = "SELECT * FROM payment_logs WHERE user=:user AND payment_date=:date ORDER by id DESC";
        $q = $db->prepare($sql);
        $q->execute(array(':user' => $_GET['id'], ':date' => $_GET['date']));
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        echo "<table class='large-12 columns'>";
        echo "<thead>";
        echo "<tr>";
        echo "<td>Last Update Date:</td>";
        echo "<td>Status</td>";
        echo "<td>Updated by</td>";
        echo "</tr>";
        echo "</thead>";

        foreach ($rows as $row) {
            echo "<tr>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";

            $query = "SELECT * FROM sales_staff WHERE id='" . $row['taken_by'] . "' LIMIT 1";
            $qq = $db->prepare($query);
            $qq->execute();

            $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
            foreach ($row1 as $row1) {
                echo "<td>" . $row1['fullname'] . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    if ($type == "update-log") {
        $date = $_GET['date'];
        $user = $_GET['id'];

        echo "<h2>Update Pending Status</h2>";
        echo "<div class='large-12 panel' id='paymentResult'>";
        echo "<input type='text' name='status' id='paymentstatus'>";
        echo "<input type='hidden' id='paymentuser' value='" . $user . "'>";
        echo "<input type='hidden' id='paymentdate' value='" . $date . "'>";
        echo "<a href='javascript:updatelog();' id='paymentupdate' class='tiny button'>Update</a>";
    }
    if ($type == "save-log") {
        $taken_by = $_SESSION['staff_id'];
        $date = $_GET['date'];
        $user = $_GET['id'];
        $status = $_GET['status'];
        $sql = "INSERT into payment_logs(user,status,payment_date,taken_by) VALUES(:user,:status,:payment_date,:taken_by)";
        $q = $db->prepare($sql);
        $q->execute(array(':user' => $user, ':status' => $status, ':payment_date' => $date, ':taken_by' => $taken_by));

        echo "<div class='alert-box success'>Log Updated, Now you can close this window</div>";
    }
    if ($type == "data-installments") {
        if (preg_match("/root/", $_SESSION['user_level']) or preg_match("/admin/", $_SESSION['user_level'])) {

            $sql = "SELECT * FROM installments WHERE agent_id=:id";
            $q = $db->prepare($sql);
            $q->execute(array(':id' => $_GET['id']));
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            echo "<table class='large-12 columns'> <thead><tr><td>Date</td><td>Advance</td><td>Monthly</td><td>Duration</td><td>Product</td></tr></thead>";
            foreach ($rows as $row) {

                echo "<tr>";
                echo "<td>" . $row['date'] . "</td>";
                echo "<td>" . $row['first_payment'] . "</td>";
                echo "<td>" . $row['monthly_payment'] . "</td>";
                echo "<td>" . $row['duration'] . "</td>";

                $query = "SELECT * FROM products WHERE id='" . $row['product_id'] . "' LIMIT 1";
                $qq = $db->prepare($query);
                $qq->execute();
                $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
                foreach ($row1 as $row1) {
                }
                echo "</tr>";
            }

            echo "</table>";

            try {

                $sql = "SELECT balance,agent_id, SUM(balance) as total FROM installments WHERE agent_id=:id";
                $q = $db->prepare($sql);
                $q->execute(array(':id' => $_GET['id']));
                $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                echo "" . $e . "";
            }

            foreach ($rows as $rows) {
                echo "<h4>Total Balance: " . $rows['total'] . "</h4>";
            }
        }
    }
    if ($type == "data-members") {
        if (preg_match("/root/", $_SESSION['user_level']) or preg_match("/admin/", $_SESSION['user_level'])) {
            $sql = "SELECT * FROM members WHERE agent_id=:id ORDER by type ASC";
            $q = $db->prepare($sql);
            $q->execute(array(':id' => $_GET['id']));
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            $i = 1;
            echo "<table class='large-12 columns'>";
            echo "<thead><tr><td>#</td><td>Name</td><td>Contact</td><td>ID Card</td><td>Type:</td><td>Actions</td></tr></thead>";
            foreach ($rows as $row) {
                echo "<tr><td>" . $i . "</td><td>" . $row['fullname'] . "</td><td>" . $row['contact_no'] . "</td><td>" . $row['id_no'] . "</td>";
                echo "<td>" . $row['type'] . "</td>";
                echo "<td><a class='tiny button' href='" . $siteurl . "customer/" . $row['id'] . "'>View</a></td></tr>";
                $i++;
            }
            echo "</table>";
        }
    }
    
    if ($type == "approve") {

        $sms = $_GET['sms'];
        if ($sms == "yes") {
            try {
                $sql = "UPDATE members SET status='approved' WHERE id=:id  LIMIT 1";
                $q = $db->prepare($sql);
                $q->execute(array(':id' => $_GET['id']));
                echo "<div class='success alert-box'>Customer Has Been Approved</div>";
            } catch (PDOException $e) {
                echo "" . $e . "";
            }

            try {
                $sql = "SELECT * FROM members WHERE id=:id LIMIT 1";
                $q = $db->prepare($sql);
                $q->execute(array(':id' => $_GET['id']));
                $rows = $q->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    include 'nexmo/NexmoMessage.php';

                    // Step 1: Declare new NexmoMessage.
                    $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
                    $msg = urldecode("Dear " . $row['fullname'] . ", your application has been approved. To proceed with your installment please visit our showroom at Janvaree Magu %0ALitus Automobiles");

                    //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

                    // Step 2: Use sendText( $to, $from, $message ) method to send a message.
                    $info = $nexmo_sms->sendText('+960' . $row['contact_no'] . '', 'Litus', $msg);

                    // Step 3: Display an overview of the message
                    echo $nexmo_sms->displayOverview($info);
                }
            } catch (PDOException $e) {
                echo "" . $e . "";
            }
        } else {

            try {
                $sql = "UPDATE members SET status='approved' WHERE id=:id  LIMIT 1";
                $q = $db->prepare($sql);
                $q->execute(array(':id' => $_GET['id']));
                echo "<div class='success alert-box'>Customer Has Been Approved Without SMS Notification</div>";
            } catch (PDOException $e) {
                echo "" . $e . "";
            }
        }
    }
    if ($type == "search") {

        if (preg_match('/product:/', $id)) {

            $iid = str_replace("product:", "", $id);

            $sql = "SELECT * FROM products WHERE agent_id='" . $_SESSION['agent_id'] . "' AND engine_no LIKE '%" . $iid . "%' OR frame_no
				LIKE '%" . $iid . "%' OR name LIKE '%" . $iid . "%' OR color LIKE '%" . $iid . "%'";
            $q = $db->prepare($sql);
            $q->execute();
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            $rowCount = $q->rowCount();
            if ($rowCount == 0) {
                echo "<div class='alert-box alert'>Sorry Product Not Found</div>";
            } else {
                foreach ($rows as $rows) {
                    $stat = $rows['status'];
                    $Msg = "";
                    if ($stat == "0") {

                        $Msg = "Open";
                    }
                    if ($stat == "1") {
                        $Msg = "Installment";
                    }

                    if ($stat == "2") {
                        $Msg = "Cash <a href='" . $siteurl . "customer/" . $rows['user'] . "'>View</a>";
                    }
                    echo "<div class='list'>";
                    echo "<a>" . $rows['name'] . " (" . $rows['engine_no'] . ")</a>";

                    $query = "SELECT * FROM installments WHERE product_id='" . $rows['id'] . "' LIMIT 1";
                    $qq = $db->prepare($query);
                    $qq->execute();
                    $row = $qq->fetchAll(PDO::FETCH_ASSOC);
                    $rowCount = $qq->rowCount();
                    if ($rowCount == 0) {
                    } else {
                        foreach ($row as $row) {

                            echo "<br><a href='" . $siteurl . "customer/" . $row['user'] . "'>View Customer</a>";
                        }
                    }
                    echo "<span class='right alert label'>
							";
                    echo $Msg;
                    echo "</span>";
                    echo "</div>";
                }
            }
        }
        if (preg_match("/available:/", $id)) {
            $iid = str_replace("available:", "", $id);

            $sql = "SELECT * FROM products WHERE status='0' AND name LIKE '%" . $iid . "%'";
            $q = $db->prepare($sql);
            $q->execute();
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            $rowCount = $q->rowCount();
            if ($rowCount == 0) {
                echo "<div class='alert-box alert'>Sorry Product Not Found</div>";
            } else {
                foreach ($rows as $rows) {

                    echo "<div class='list'>";
                    echo "<a>" . $rows['name'] . " (" . $rows['engine_no'] . ")</a>";
                    echo "<span class='right alert label'>
							Available";

                    echo "<span>";
                    echo "</div>";
                }
            }
        } else {

            try {
                $sql = "SELECT * FROM members WHERE agent_id='" . $_SESSION['agent_id'] . "' AND fullname LIKE '%" . $id . "%' OR contact_no
				LIKE '%" . $id . "%' OR id_no LIKE '%" . $id . "%' OR type LIKE '%" . $id . "%'";
                $q = $db->prepare($sql);
                $q->execute();

                $rows = $q->rowCount();
                $row = $q->fetchAll(PDO::FETCH_ASSOC);
                if ($rows == 0) {
                    echo "<div class='alert-box'>Sorry Customer Not Found</div>";
                } else {
                    foreach ($row as $row) {
                        echo "<div class='list'>";
                        echo "<a href='" . $siteurl . "customer/" . $row['id'] . "'>" . $row['fullname'] . "</a>";
                        echo "<span class='right alert label'>" . $row['type'] . "<span>";
                        echo "</div>";
                    }
                }
            } catch (PDOException $e) {
                echo "<div class='alert-box'>" . $e . "</div>";
            }
        }
        // End

    }


 
    if ($type == "customer") {
        try {
            $sql = "SELECT * FROM members WHERE id=:id";
            $q = $db->prepare($sql);
            $q->execute(array(
                ':id' => $id,
            ));
            $rows = $q->rowCount();
            if ($rows == 0) {
                echo "<div class='alert-box alert'>Sorry Customer not found</div>";
            } else {
                $row = $q->fetchAll(PDO::FETCH_ASSOC);
                foreach ($row as $row) {
                    echo "<div class='large-12 columns'>";
                    echo "<h3>Customer Details</h3>";
                    echo "<table class='large-12 columns'>";
                    echo "<div class='alert-box info'>" . $row['fullname'] . "</div>";
                    echo "<thead>";
                    echo "<tr>";
                    echo "<td>Name:</td>";
                    echo "<td>Contact Number:</td>";
                    echo "<td>ID Card No:</td>";
                    echo "</tr>";
                    echo "</thead>";
                    echo "<tr>";
                    echo "<td>" . $row['fullname'] . "</td>";
                    echo "<td>" . $row['contact_no'] . "</td>";
                    echo "<td>" . $row['id_no'] . "</td>";
                    echo "</tr>";
                    echo "</table>";

                    $query = "SELECT * FROM installments WHERE user=:user";
                    $q = $db->prepare($query);
                    $q->execute(array(':user' => $row['id']));
                    $row1 = $q->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($row1 as $row1) {
                        echo "<table>";
                        echo "<h5>Installment:</h5>";
                        echo "<thead>
						  <tr>
						  <td>Product</td>
						  <td>Duration</td>
						  <td>Balance</td>
						  <td>Due Date</td>
						  </tr>
						  </thead>";
                        $d1 = new DateTime($row['date']);
                        $d2 = new DateTime();
                        $d3 = $d1->diff($d2);
                        $d4 = ($d3->y * 12) + $d3->m;

                        if ($d4 > $row1['duration']) {
                            echo "<div class='alert-box alert'>This installment is " . $d4 . " Months (Expired)</div>";
                        } else {
                            echo "<div class='alert-box success'>This installment is " . $d4 . " Months Old</div>";
                        }

                        $query2 = "SELECT * FROM products WHERE id=:product LIMIT 1";
                        $q = $db->prepare($query2);
                        $q->execute(array(
                            ':product' => $row1['product_id'],
                        ));
                        $row2 = $q->fetchAll(PDO::FETCH_ASSOC);

                        echo "<tr>";
                        foreach ($row2 as $row2) {
                            echo "<td>" . $row2['name'] . " (" . $row2['engine_no'] . ")</td>";
                        }
                        echo "<td>" . $row1['duration'] . " Months</td>";
                        echo "<td>" . $row1['balance'] . "</td>";
                        echo "<td>" . $row1['next_due_date'] . "</td>";
                        echo "</tr>";
                        echo "</table>";
                    }
                }
            }
        } catch (PDOException $e) {
            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
    }

    if ($type == "product") {
        $sql = "SELECT * FROM products WHERE id=:id LIMIT 1";
        $q = $db->prepare($sql);
        $q->execute(array(
            ':id' => $id,
        ));
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            echo "<table class='large-12 columns'>";
            echo "<thead>";
            echo "<tr>";
            echo "<td>Name:</td>";
            echo "<td>Engine Number</td>";
            echo "<td>Color:</td>";
            echo "<td>Chasis Number</td>";
            echo "<td>Sale Price</td>";
            echo "<td>Registration No:</td>";
            echo "</tr>";
            echo "</thead>";

            echo "<tr>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['engine_no'] . "</td>";
            echo "<td>" . $row['color'] . "</td>";
            echo "<td>" . $row['frame_no'] . "</td>";
            echo "<td>" . $row['sale_price'] . "</td>";
            echo "<td>" . $row['registration_number'] . "</td>";
            echo "</tr>";
            echo "</table>";
        }
    }
    if ($type == "product_json") {
        $sql = "SELECT * FROM products WHERE id=:id LIMIT 1";
        $q = $db->prepare($sql);
        $q->execute(array(':id' => $id));
        $rows = $q->fetchAll(PDO::FETCH_OBJ);
        foreach ($rows as $obj) {
            $var[] = $obj;
        }

        echo '{"product":' . json_encode($var) . '}';
    }

    if ($type == "check") {
        echo "<b>Products</b>";
        $sql = "SELECT * FROM members WHERE type='cash'";
        $q = $db->prepare($sql);
        $q->execute();
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $rows) {

            $sql2 = "SELECT * FROM products WHERE user='" . $rows['id'] . "' LIMIT 1";
            $qq = $db->prepare($sql2);
            $qq->execute();
            $rowCount = $qq->rowCount();
            if ($rowCount == 0) {
                echo "<h3>" . $rows['id'] . "</h3>";
            }
            $row = $qq->fetchAll(PDO::FETCH_ASSOC);
            foreach ($row as $row) {
                echo "" . $row['status'] . " <br>" . $row['id'] . "<br>";

                $sql3 = "SELECT * FROM payments WHERE type='cash' AND product='" . $row['id'] . "'";
                $qqq = $db->prepare($sql3);
                $qqq->execute();
                $rows1 = $qqq->rowCount();
                if ($rows1 == 0) {
                    echo "<h2>" . $row['id'] . "</h2>";
                }
            }
        }
    }

    if ($type == "sms") {
        include 'nexmo/NexmoMessage.php';

        $sql = "SELECT * FROM members GROUP by contact_no ORDER by id DESC";
        $q = $db->prepare($sql);
        $q->execute();
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {

            $contact = $row['contact_no'];
            $length = strlen($contact);
            if ($length == 7) {

                // Step 1: Declare new NexmoMessage.
                $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
                $msg = urldecode("Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344");

                //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

                // Step 2: Use sendText( $to, $from, $message ) method to send a message.
                $info = $nexmo_sms->sendText('+960' . $contact . '', 'Litus', $msg);

                // Step 3: Display an overview of the message
                echo $nexmo_sms->displayOverview($info);
            } else {
                echo "Error";
            }
        }

        $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
        $msg = urldecode("Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344");

        //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

        // Step 2: Use sendText( $to, $from, $message ) method to send a message.
        $info = $nexmo_sms->sendText('+9607935859', 'Litus', $msg);

        // Step 3: Display an overview of the message
        echo $nexmo_sms->displayOverview($info);

        $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
        $msg = urldecode("Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344");

        //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

        // Step 2: Use sendText( $to, $from, $message ) method to send a message.
        $info = $nexmo_sms->sendText('+9609988556', 'Litus', $msg);

        // Step 3: Display an overview of the message
        echo $nexmo_sms->displayOverview($info);

        $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
        $msg = urldecode("Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344");

        //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

        // Step 2: Use sendText( $to, $from, $message ) method to send a message.
        $info = $nexmo_sms->sendText('+9609988556', 'Litus', $msg);

        // Step 3: Display an overview of the message
        echo $nexmo_sms->displayOverview($info);

        $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
        $msg = urldecode("Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344");

        //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

        // Step 2: Use sendText( $to, $from, $message ) method to send a message.
        $info = $nexmo_sms->sendText('+9607781514', 'Litus', $msg);

        // Step 3: Display an overview of the message
        echo $nexmo_sms->displayOverview($info);

        $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
        $msg = urldecode("Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344");

        //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

        // Step 2: Use sendText( $to, $from, $message ) method to send a message.
        $info = $nexmo_sms->sendText('+9609998518', 'Litus', $msg);

        // Step 3: Display an overview of the message
        echo $nexmo_sms->displayOverview($info);
    }
}
