 <!-- THIS ACCESS CONTROL IS TO BE INSERTED IN MAIN HEADER WHEN USER TABLE HAS BEEN FINALIZED -->
 
 
 <!-- access control -->
                <!-- <?php if(isRole("superAdmin")): ?> -->
                <a href="dashboard.php">Super Admin(Temp)</a>
                <!-- <?php endif; ?> -->
                
                <a href="dashboard.php">Home</a>
                <!-- <?php if(isRole("superAdmin") || isRole("admin") || isRole("nurse") || isRole("BHW")): ?> -->
                <a href="">Patients</a>
                <a href="">Services</a>
                <!-- <?php endif; ?>
                <?php if(isRole("superAdmin") || isRole("admin") || isRole("nurse")): ?> -->
                
                <a href="inventory.php">Inventory</a>
                <!-- <?php endif; ?>
                <?php if(isRole("superAdmin") || isRole("admin") || isRole("nurse") || isRole("BHW")): ?> -->
                <a href="">Contact Us</a>
                <!-- <?php endif; ?> -->
                 <!-- /ACCESS CONTROL -->