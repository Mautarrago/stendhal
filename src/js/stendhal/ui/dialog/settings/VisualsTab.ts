/***************************************************************************
 *                    Copyright © 2024 - Faiumoni e. V.                    *
 ***************************************************************************
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { AbstractSettingsTab } from "./AbstractSettingsTab";

import { SettingsDialog } from "../SettingsDialog";

import { SettingsComponent } from "../../toolkit/SettingsComponent";

import { singletons } from "../../../SingletonRepo";

import { StandardMessages } from "../../../util/StandardMessages";


export class VisualsTab extends AbstractSettingsTab {

	constructor(parent: SettingsDialog, element: HTMLElement) {
		super(element);
		const config = singletons.getConfigManager();

		const col1 = this.child("#col1")!;

		parent.createCheckBox("chk_light", "effect.lighting",
				"Efeitos de iluminação ativados", "Efeitos de iluminação desativados", function() {
					StandardMessages.changeNeedsRefresh();
				});

		parent.createCheckBox("chk_weather", "effect.weather",
				"Clima ativado", "Clima desativado", function() {
					StandardMessages.changeNeedsRefresh();
				})!;

		parent.createCheckBox("chk_blood", "effect.blood",
				"Imagens violentas ativadas", "Imagens violentas desativadas");

		parent.createCheckBox("chk_nonude", "effect.no-nude",
				"Personagens sem roupa usam roupa íntima", "Personagens sem roupa não são cobertos");

		parent.createCheckBox("chk_shadows", "effect.shadows",
				"Sombras ativadas", "Sombras desativadas");

		parent.createCheckBox("chk_clickindicator", "click-indicator",
				"Exibindo cliques", "Não exibir cliques");

		const chkAnimate = new SettingsComponent("chk_animate", "Animar");
		chkAnimate.setConfigId("activity-indicator.animate");
		chkAnimate.setEnabled(config.getBoolean("activity-indicator"));
		chkAnimate.addListener((evt: Event) => {
			StandardMessages.changeNeedsRefresh();
			parent.refresh();
		});

		const chkActivityInd = new SettingsComponent("chk_activityindicator", "Indicador de atividade dos objetos");
		chkActivityInd.setConfigId("activity-indicator");
		chkActivityInd.setTooltip("Display an indictor over certain interactive objects and corpses"
				+ " that aren't empty");
		chkActivityInd.addListener((evt: Event) => {
			chkAnimate.setEnabled(chkActivityInd.getValue() as boolean);
			StandardMessages.changeNeedsRefresh();
			parent.refresh();
		});
		chkActivityInd.addTo(col1);
		chkAnimate.addTo(col1);
		chkAnimate.componentElement.classList.add("indented");

		const chkParallax = new SettingsComponent("chk_parallax", "Fundos com efeito paralaxe");
		chkParallax.setTooltip("Efeito paralaxe ativado", "Efeito paralaxe desativado");
		chkParallax.setConfigId("effect.parallax");
		chkParallax.addListener((evt: Event) => {
			StandardMessages.changeNeedsRefresh();
			parent.refresh();
		});
		chkParallax.addTo(col1);

		const chkEntityOverlay = new SettingsComponent("chk_entity_overlay",
				"Efeitos sobre personagens e criaturas");
		chkEntityOverlay.setValue(config.getBoolean("effect.entity-overlay"));
		chkEntityOverlay.addListener((evt: Event) => {
			config.set("effect.entity-overlay", chkEntityOverlay.getValue());
			StandardMessages.changeNeedsRefresh();
			parent.refresh();
		});
		chkEntityOverlay.addTo(col1);
	}
}
