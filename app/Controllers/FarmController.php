<?php

require_once __DIR__ . '/impl/FarmControllerImpl.php';

class FarmController extends Controller
{
    public function addPlot(): void
    {
        farm_controller_add_plot($this);
    }

    public function updatePlot(): void
    {
        farm_controller_update_plot($this);
    }

    public function deletePlot(): void
    {
        farm_controller_delete_plot($this);
    }

    public function addCrop(): void
    {
        farm_controller_add_crop();
    }

    public function updateCrop(): void
    {
        farm_controller_update_crop();
    }

    public function deleteCrop(): void
    {
        farm_controller_delete_crop();
    }

    public function addTask(): void
    {
        farm_controller_add_task();
    }

    public function toggleTask(): void
    {
        farm_controller_toggle_task();
    }

    public function deleteTask(): void
    {
        farm_controller_delete_task();
    }

    public function addIrrigation(): void
    {
        farm_controller_add_irrigation();
    }

    public function deleteIrrigation(): void
    {
        farm_controller_delete_irrigation();
    }

    public function addExpense(): void
    {
        farm_controller_add_expense();
    }

    public function deleteExpense(): void
    {
        farm_controller_delete_expense();
    }

    public function addHarvest(): void
    {
        farm_controller_add_harvest();
    }

    public function deleteHarvest(): void
    {
        farm_controller_delete_harvest();
    }

    public function convertHarvestToProduct(): void
    {
        farm_controller_convert_harvest_to_product($this);
    }

    public function exportCsv(): void
    {
        farm_controller_export_csv();
    }
}
