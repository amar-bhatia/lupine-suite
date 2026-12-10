<div class="nav-tabs-custom">
    <ul class="nav nav-pills nav-stacked">
        <li class="<?php echo (service('router')->methodName() == 'manageLeadDetails')?'active':''; ?>">
            <a href="<?php echo base_url('manage-lead-details/'.$lead_id); ?>" class="lead-details-navigation" data-detail_type="profile">
                <i class="fa fa-user"></i> Profile
            </a>
        </li>
        <li class="<?php echo (service('router')->methodName() == 'manageLeadCalls')?'active':''; ?>">
            <a href="<?php echo base_url('manage-lead-calls/'.$lead_id); ?>" class="lead-details-navigation" data-detail_type="calls">
                <i class="fa fa-phone"></i> Calls
            </a>
        </li>
        <li class="<?php echo (service('router')->methodName() == 'manageLeadMeetings')?'active':''; ?>">
           <a href="<?php echo base_url('manage-lead-meetings/'.$lead_id); ?>" class="lead-details-navigation" data-detail_type="meetings">
               <i class="fa fa-users" aria-hidden="true"></i> Meetings
           </a> 
        </li>
        <li class="<?php echo (in_array(service('router')->methodName(),['manageQuotations','saveQuotation']))?'active':''; ?>">
           <a href="<?php echo base_url('manage-quotations/'.$lead_id); ?>" class="lead-details-navigation" data-detail_type="quotations">
               <i class="fa fa-money" aria-hidden="true"></i> Quotations
           </a> 
        </li>
    </ul>
</div>